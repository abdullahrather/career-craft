<?php

declare(strict_types=1);

use App\Billing\Plans;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;

/** Stands in for Stripe's API: records each request and answers like Stripe's test mode. */
final class FakeStripeApi implements ClientInterface
{
    /** @var list<array{0: string, 1: string, 2: array<string, mixed>}> */
    public array $requests = [];

    public bool $down = false;

    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
    {
        $path = (string) parse_url($absUrl, PHP_URL_PATH);
        $this->requests[] = [$method, $path, $params];
        if ($this->down) {
            return [json_encode(['error' => ['type' => 'api_error', 'message' => 'Stripe is having a moment']]), 500, []];
        }

        return match ($path) {
            // Made for a new customer, and fetched for one who has paid before.
            '/v1/customers', '/v1/customers/cus_test' => [json_encode(['id' => 'cus_test', 'object' => 'customer']), 200, []],
            '/v1/checkout/sessions' => [json_encode(['id' => 'cs_test', 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.com/c/pay/cs_test']), 200, []],
            '/v1/billing_portal/sessions' => [json_encode(['id' => 'bps_test', 'object' => 'billing_portal.session', 'url' => 'https://billing.stripe.com/p/session/test']), 200, []],
            default => [json_encode(['error' => ['type' => 'invalid_request_error', 'message' => "Unexpected {$method} {$path}"]]), 404, []],
        };
    }

    /** @return array<string, mixed> The parameters of the one checkout session created. */
    public function session(): array
    {
        $sessions = array_values(array_filter($this->requests, fn (array $request): bool => $request[1] === '/v1/checkout/sessions'));
        expect($sessions)->toHaveCount(1);

        return $sessions[0][2];
    }
}

/** A Stripe webhook for the given customer. */
function stripeEvent(string $type, array $object): array
{
    return ['id' => 'evt_'.uniqid(), 'type' => $type, 'data' => ['object' => ['customer' => 'cus_test', ...$object]]];
}

function subscriptionEvent(string $type, string $status = 'active'): array
{
    return stripeEvent($type, ['id' => 'sub_test', 'status' => $status, 'metadata' => ['type' => 'default'], 'items' => ['data' => [['id' => 'si_test', 'price' => ['id' => 'price_pro', 'product' => 'prod_pro'], 'quantity' => 1]]]]);
}

function lifetimeEvent(string $type = 'checkout.session.completed', string $status = 'paid', array $metadata = ['plan' => 'lifetime']): array
{
    return stripeEvent($type, ['id' => 'cs_test', 'object' => 'checkout.session', 'mode' => 'payment', 'payment_status' => $status, 'metadata' => $metadata]);
}

/** Posts a webhook signed the way Stripe signs it, with the given secret. */
function stripeWebhook(array $payload, string $secret = 'whsec_test'): TestResponse
{
    $body = (string) json_encode($payload);
    $time = time();
    $signature = "t={$time},v1=".hash_hmac('sha256', "{$time}.{$body}", $secret);

    return test()->call('POST', '/stripe/webhook', server: ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], content: $body);
}

beforeEach(function (): void {
    config(['plans.limits' => true, 'cashier.secret' => 'sk_test_fake', 'cashier.webhook.secret' => 'whsec_test', 'plans.prices' => ['pro' => 'price_pro', 'lifetime' => 'price_lifetime']]);
    $this->stripe = new FakeStripeApi;
    ApiRequestor::setHttpClient($this->stripe);
});

afterEach(fn () => ApiRequestor::setHttpClient(null));

describe('Offering plans', function (): void {
    it('offers Pro and Lifetime on the free plan', function (): void {
        $this->actingAs(candidate())->get(route('settings'))->assertOk()
            ->assertSeeInOrder(['Plan', 'Free', 'Upgrade to Pro', 'Buy Lifetime', 'Stripe handles the payment, adds VAT'])
            ->assertDontSee('Billing and invoices');
    });

    it('offers nothing without Stripe, its prices or plan limits', function (array $config): void {
        config($config);
        $user = candidate();

        $this->actingAs($user)->get(route('settings'))->assertOk()->assertDontSee('Upgrade to Pro');
        $this->post(route('billing.checkout', 'pro'))->assertNotFound();
        expect($this->stripe->requests)->toBe([]);
    })->with([
        'no Stripe key' => [['cashier.secret' => null]],
        'no webhook signing secret' => [['cashier.webhook.secret' => null]],
        'no Lifetime price' => [['plans.prices.lifetime' => null]],
        'limits off' => [['plans.limits' => false]],
    ]);
});

describe('Paying', function (): void {
    it('sends Pro to Stripe Checkout as a monthly subscription, with VAT', function (): void {
        $user = candidate();

        $this->actingAs($user)->post(route('billing.checkout', 'pro'))->assertRedirect('https://checkout.stripe.com/c/pay/cs_test');

        $session = $this->stripe->session();
        expect($session['mode'])->toBe('subscription')
            ->and($session['customer'])->toBe('cus_test')
            ->and($session['line_items'][0]['price'])->toBe('price_pro')
            ->and($session['automatic_tax']['enabled'])->toBe('true')
            ->and($session['tax_id_collection']['enabled'])->toBe('true')
            ->and($session['billing_address_collection'])->toBe('required')
            // Stripe refuses automatic tax unless the address entered is saved to the customer.
            ->and($session['customer_update'])->toBe(['address' => 'auto', 'name' => 'auto'])
            ->and($session['success_url'])->toBe(route('billing.done'))
            ->and($session['cancel_url'])->toBe(route('settings'))
            ->and($user->refresh()->stripe_id)->toBe('cus_test')
            // The plan waits for Stripe's confirmation.
            ->and(Plans::of($user))->toBe('free');
    });

    it('sends Lifetime to Stripe Checkout as one payment with an invoice', function (): void {
        $this->actingAs(candidate())->post(route('billing.checkout', 'lifetime'))->assertRedirect('https://checkout.stripe.com/c/pay/cs_test');

        $session = $this->stripe->session();
        expect($session['mode'])->toBe('payment')
            ->and($session['line_items'][0])->toMatchArray(['price' => 'price_lifetime', 'quantity' => 1])
            ->and($session['invoice_creation']['enabled'])->toBe('true')
            ->and($session['metadata'])->toBe(['plan' => 'lifetime'])
            ->and($session['automatic_tax']['enabled'])->toBe('true')
            ->and($session['customer_update']['address'])->toBe('auto');
    });

    it("doesn't sell a plan the person has, or Lifetime on top of a Pro subscription", function (): void {
        $lifetime = candidate();
        $lifetime->forceFill(['plan' => 'lifetime'])->save();
        $this->actingAs($lifetime)->post(route('billing.checkout', 'pro'))->assertRedirect(route('settings'))->assertSessionHas('error', 'You are on this plan already.');

        $subscribed = User::factory()->create();
        $subscribed->forceFill(['stripe_id' => 'cus_test'])->save();
        stripeWebhook(subscriptionEvent('customer.subscription.created'))->assertOk();
        $this->actingAs($subscribed)->post(route('billing.checkout', 'pro'))->assertSessionHas('error', 'You are on this plan already.');
        $this->post(route('billing.checkout', 'lifetime'))->assertSessionHas('error', 'Cancel Pro in billing first, then buy Lifetime.');
        $this->get(route('settings'))->assertDontSee('Buy Lifetime')->assertSee(['Billing and invoices', 'To switch to Lifetime, cancel Pro in billing first.']);

        expect($this->stripe->requests)->toBe([]);
    });

    it('says when Stripe is down, instead of failing', function (): void {
        $this->stripe->down = true;

        $this->actingAs(candidate())->post(route('billing.checkout', 'pro'))
            ->assertRedirect(route('settings'))
            ->assertSessionHas('error', 'The payment could not be started. Try again in a moment.');
    });

    it('thanks the person on return, without changing the plan', function (): void {
        $user = candidate();

        $this->actingAs($user)->get(route('billing.done'))->assertRedirect(route('settings'))
            ->assertSessionHas('status', 'Thank you. Your plan changes as soon as Stripe confirms the payment, usually within seconds.');
        expect(Plans::of($user))->toBe('free');
    });
});

describe("Stripe's confirmations", function (): void {
    it('makes a subscriber Pro, with Pro limits, until the subscription ends', function (): void {
        $user = candidate();
        $user->forceFill(['stripe_id' => 'cus_test'])->save();

        stripeWebhook(subscriptionEvent('customer.subscription.created'))->assertOk();
        expect(Plans::of($user->refresh()))->toBe('pro')
            ->and(Plans::limits($user)['tailored_cvs'])->toBeNull()
            ->and($user->plan)->toBe('free');

        stripeWebhook(subscriptionEvent('customer.subscription.deleted', 'canceled'))->assertOk();
        expect(Plans::of($user->refresh()))->toBe('free')->and(Plans::limits($user)['tailored_cvs'])->toBe(3);
    });

    it('shows when a cancelled Pro subscription ends, and sells Lifetime before then', function (): void {
        $this->travelTo('2026-11-29 12:00');
        $user = candidate();
        $user->forceFill(['stripe_id' => 'cus_test'])->save();
        $user->subscriptions()->create(['type' => 'default', 'stripe_id' => 'sub_test', 'stripe_status' => 'active', 'stripe_price' => 'price_pro', 'ends_at' => '2026-12-11 12:00']);

        // Cancelled, so it won't charge again: buying Lifetime now can't charge twice.
        $this->actingAs($user)->get(route('settings'))
            ->assertSeeInOrder(['Pro', 'Cancelled: Pro until 11 December 2026', 'Buy Lifetime', 'Billing and invoices'])
            ->assertDontSee('Upgrade to Pro')
            ->assertDontSee('To switch to Lifetime, cancel Pro in billing first.');
        $this->post(route('billing.checkout', 'lifetime'))->assertRedirect('https://checkout.stripe.com/c/pay/cs_test');
        expect($this->stripe->session()['metadata'])->toBe(['plan' => 'lifetime']);
    });

    it('makes a person Lifetime once their payment is confirmed', function (string $type): void {
        $user = candidate();
        $user->forceFill(['stripe_id' => 'cus_test'])->save();

        stripeWebhook(lifetimeEvent($type))->assertOk();

        expect($user->refresh()->plan)->toBe('lifetime')->and(Plans::of($user))->toBe('lifetime');
    })->with(['card' => 'checkout.session.completed', 'a bank transfer that cleared later' => 'checkout.session.async_payment_succeeded']);

    it('waits for a payment that is still on its way, and ignores other checkouts', function (array $event): void {
        $user = candidate();
        $user->forceFill(['stripe_id' => 'cus_test'])->save();

        stripeWebhook($event)->assertOk();

        expect($user->refresh()->plan)->toBe('free');
    })->with([
        'not paid yet' => fn () => lifetimeEvent(status: 'unpaid'),
        'another purchase' => fn () => lifetimeEvent(metadata: []),
        'a subscription checkout' => fn () => stripeEvent('checkout.session.completed', ['mode' => 'subscription', 'payment_status' => 'paid', 'metadata' => ['plan' => 'lifetime']]),
        'an unknown customer' => fn () => [...lifetimeEvent(), 'data' => ['object' => [...lifetimeEvent()['data']['object'], 'customer' => 'cus_someone_else']]],
    ]);

    it("turns away a webhook without Stripe's signature", function (): void {
        $user = candidate();
        $user->forceFill(['stripe_id' => 'cus_test'])->save();

        $this->postJson('/stripe/webhook', lifetimeEvent())->assertForbidden();
        stripeWebhook(lifetimeEvent(), secret: 'whsec_someone_else')->assertForbidden();

        expect($user->refresh()->plan)->toBe('free');
    });

    it('accepts no webhook at all until the signing secret is set', function (): void {
        config(['cashier.webhook.secret' => null]);
        $user = candidate();
        $user->forceFill(['stripe_id' => 'cus_test'])->save();

        $this->postJson('/stripe/webhook', lifetimeEvent())->assertForbidden();
        $this->postJson('/stripe/webhook', subscriptionEvent('customer.subscription.created'))->assertForbidden();

        expect($user->refresh()->plan)->toBe('free')->and(Plans::of($user))->toBe('free');
    });
});

describe('The billing page', function (): void {
    it("opens Stripe's billing page for someone who has paid", function (): void {
        $user = candidate();
        $user->forceFill(['stripe_id' => 'cus_test'])->save();

        $this->actingAs($user)->get(route('settings'))->assertSee('Billing and invoices');
        $this->get(route('billing.portal'))->assertRedirect('https://billing.stripe.com/p/session/test');
        expect(collect($this->stripe->requests)->firstWhere(1, '/v1/billing_portal/sessions')[2])->toMatchArray(['customer' => 'cus_test', 'return_url' => route('settings')]);
    });

    it("isn't there for someone who never paid", function (): void {
        $this->actingAs(candidate())->get(route('billing.portal'))->assertNotFound();
    });
});
