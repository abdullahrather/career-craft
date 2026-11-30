<?php

declare(strict_types=1);

use App\Billing\Codes;
use App\Billing\Plans;
use App\Livewire\Settings\RedeemCode;
use App\Models\CodeBatch;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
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
            '/v1/coupons' => [json_encode(['id' => 'coupon_test', 'object' => 'coupon', 'percent_off' => $params['percent_off'] ?? null, 'duration' => $params['duration'] ?? null]), 200, []],
            // Cancelling Pro at the end of its month, which ends on 11 December 2026.
            '/v1/subscriptions/sub_test' => [json_encode(['id' => 'sub_test', 'object' => 'subscription', 'status' => 'active', 'cancel_at_period_end' => true]), 200, []],
            '/v1/subscription_items/si_test' => [json_encode(['id' => 'si_test', 'object' => 'subscription_item', 'current_period_end' => strtotime('2026-12-11 12:00:00 UTC')]), 200, []],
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

/** A person who has Pro through a Stripe subscription that will charge again. */
function proSubscriber(): User
{
    $user = candidate();
    $user->forceFill(['stripe_id' => 'cus_test'])->save();
    $subscription = $user->subscriptions()->create(['type' => 'default', 'stripe_id' => 'sub_test', 'stripe_status' => 'active', 'stripe_price' => 'price_pro']);
    $subscription->items()->create(['stripe_id' => 'si_test', 'stripe_product' => 'prod_pro', 'stripe_price' => 'price_pro', 'quantity' => 1]);

    return $user;
}

/** The one code of a new batch, as people would type it. */
function oneCode(string $kind = CodeBatch::LIFETIME, ?int $percent = null, int $uses = 1, ?string $expires = null): string
{
    return Codes::makeBatch('batch-'.uniqid(), $kind, 1, $percent, $uses, $expires !== null ? now()->parse($expires) : null)->codes()->sole()->formatted();
}

describe('Making codes', function (): void {
    it('makes a batch of Lifetime codes and writes them to a CSV file', function (): void {
        Storage::fake('local');

        $this->artisan('careercraft:codes', ['name' => 'Marketplace 2026', 'count' => 3, '--lifetime' => true, '--expires' => '2027-01-31'])
            ->expectsOutputToContain('Made 3 codes in the batch Marketplace 2026.')
            ->assertSuccessful();

        $batch = CodeBatch::query()->sole();
        $lines = explode("\n", trim((string) Storage::disk('local')->get('codes/marketplace-2026.csv')));
        expect($batch->only('kind', 'percent_off', 'uses_per_code'))->toBe(['kind' => 'lifetime', 'percent_off' => null, 'uses_per_code' => 1])
            ->and($batch->expires_at->toDateTimeString())->toBe('2027-01-31 23:59:59')
            ->and($lines[0])->toBe('code')
            ->and(array_slice($lines, 1))->toHaveCount(3)
            ->each->toMatch('/^[A-HJKMNP-Z2-9]{4}-[A-HJKMNP-Z2-9]{4}-[A-HJKMNP-Z2-9]{4}$/');
    });

    it('makes discount codes usable more than once', function (): void {
        Storage::fake('local');

        $this->artisan('careercraft:codes', ['name' => 'newsletter', 'count' => 2, '--percent' => 20, '--uses' => 50])->assertSuccessful();

        expect(CodeBatch::query()->sole()->only('kind', 'percent_off', 'uses_per_code'))->toBe(['kind' => 'discount', 'percent_off' => 20, 'uses_per_code' => 50]);
    });

    it("refuses a batch it can't make sense of", function (array $arguments, string $message): void {
        Storage::fake('local');
        $this->travelTo('2026-12-01 10:00');
        Codes::makeBatch('taken', CodeBatch::LIFETIME, 1);

        $this->artisan('careercraft:codes', ['name' => 'new', 'count' => 1, ...$arguments])->expectsOutputToContain($message)->assertFailed();

        expect(CodeBatch::query()->count())->toBe(1);
    })->with([
        'a name in use' => [['name' => 'taken', '--lifetime' => true], 'There is a batch called taken already.'],
        'the same file name' => [['name' => 'Taken!', '--lifetime' => true], 'Another batch has the same file name, codes/taken.csv.'],
        'no file name' => [['name' => '!!!', '--lifetime' => true], 'The name needs letters or digits, for the file name.'],
        'no codes' => [['count' => 0, '--lifetime' => true], 'The count must be a whole number from 1 to 10000.'],
        'neither kind' => [[], 'Choose either --lifetime or --percent.'],
        'both kinds' => [['--lifetime' => true, '--percent' => 10], 'Choose either --lifetime or --percent.'],
        'a free payment' => [['--percent' => 100], 'The percentage must be a whole number from 1 to 99.'],
        'no uses' => [['--lifetime' => true, '--uses' => 0], 'Each code must be usable at least once.'],
        'a past expiry' => [['--lifetime' => true, '--expires' => '2026-11-30'], 'The expiry must be a date from today on, as YYYY-MM-DD.'],
    ]);

    it('lists each batch with how often its codes were redeemed', function (): void {
        $batch = Codes::makeBatch('spring', CodeBatch::LIFETIME, 2, usesPerCode: 5);
        Codes::redeem(candidate(), $batch->codes()->first()->formatted());

        $this->artisan('careercraft:code-batches')
            ->expectsTable(['Batch', 'For', 'Codes', 'Uses per code', 'Redeemed', 'Expires'], [['spring', 'Lifetime', 2, 5, 1, 'never']])
            ->assertSuccessful();
    });
});

describe('Redeeming a code', function (): void {
    it('grants the Lifetime plan, however the code is typed', function (): void {
        $user = candidate();
        $code = oneCode();

        Livewire::actingAs($user)->test(RedeemCode::class)
            ->set('code', ' '.strtolower(str_replace('-', ' ', $code)).' ')
            ->call('redeem')
            ->assertHasNoErrors()
            ->assertRedirect(route('settings'));

        expect(Plans::of($user->refresh()))->toBe('lifetime')
            ->and(session('status'))->toBe('Code redeemed: you are on the Lifetime plan now.')
            ->and(CodeBatch::query()->sole()->codes()->sole()->redemptions)->toBe(1);
    });

    it('brings a code from a link through signing in to the plan card', function (): void {
        $this->get('/redeem?code=ABCD-EFGH-JKLM')->assertRedirect('/login');

        $user = candidate();
        $this->actingAs($user)->get('/redeem?code=ABCD-EFGH-JKLM')->assertRedirect(route('settings', ['code' => 'ABCD-EFGH-JKLM']).'#plan');
        $this->get(route('settings', ['code' => 'ABCD-EFGH-JKLM']))->assertSee('Have a code?');
        Livewire::withQueryParams(['code' => 'ABCD-EFGH-JKLM'])->actingAs($user)->test(RedeemCode::class)->assertSet('code', 'ABCD-EFGH-JKLM');
    });

    it('turns away a code that is unknown, expired, used up or already used by the person', function (): void {
        $this->travelTo('2026-12-01 10:00');
        $expired = oneCode(expires: '2026-11-30 23:59:59');
        $single = oneCode();
        $shared = oneCode(CodeBatch::DISCOUNT, 10, uses: 5);
        Codes::redeem(candidate(), $single);
        $user = candidate();

        $refused = fn (string $code, string $message) => Livewire::actingAs($user)->test(RedeemCode::class)->set('code', $code)->call('redeem')->assertHasErrors(['code'])->assertSee($message);
        $refused('AAAA-BBBB-CCCC', "This code isn't valid.");
        $refused($expired, 'This code has expired.');
        $refused($single, 'This code has been used up.');
        expect(Plans::of($user->refresh()))->toBe('free');

        Codes::redeem($user, $shared);
        $refused($shared, 'You have used this code already.');
        $refused(oneCode(CodeBatch::DISCOUNT, 30), 'You have a discount waiting');
    });

    it('leaves a code for someone else when the person has Lifetime already', function (): void {
        $user = candidate();
        $user->forceFill(['plan' => 'lifetime'])->save();

        Livewire::actingAs($user)->test(RedeemCode::class)->set('code', oneCode())->call('redeem')->assertSee('You are on the Lifetime plan already');

        expect(CodeBatch::query()->sole()->codes()->sole()->redemptions)->toBe(0);
    });

    it('stops guessing after ten tries an hour', function (): void {
        $user = candidate();
        $code = oneCode();
        $card = Livewire::actingAs($user)->test(RedeemCode::class);
        foreach (range(1, RedeemCode::TRIES) as $try) {
            $card->set('code', "WRONG{$try}")->call('redeem');
        }

        $card->set('code', $code)->call('redeem')->assertSee('Too many tries. Try again in 60 minutes.');
        expect(Plans::of($user->refresh()))->toBe('free');

        RateLimiter::clear("redeem-code:{$user->id}");
        $card->set('code', $code)->call('redeem')->assertHasNoErrors();
    });

    it("cancels a renewing Pro subscription when the code grants Lifetime, so it can't charge again", function (): void {
        $user = proSubscriber();

        $message = Codes::redeem($user, oneCode());

        $cancel = collect($this->stripe->requests)->firstWhere(1, '/v1/subscriptions/sub_test');
        expect($cancel[2])->toBe(['cancel_at_period_end' => 'true'])
            ->and($message)->toBe("Code redeemed: you are on the Lifetime plan now. Your Pro subscription is cancelled and won't charge again. It ends on 11 December 2026.")
            ->and(Plans::of($user->refresh()))->toBe('lifetime')
            ->and(Plans::renewing($user))->toBeFalse();
    });

    it("still grants Lifetime when Stripe can't cancel Pro, and says to cancel it in billing", function (): void {
        $user = proSubscriber();
        $this->stripe->down = true;

        expect(Codes::redeem($user, oneCode()))->toContain("Your Pro subscription couldn't be cancelled: cancel it in billing")
            ->and(Plans::of($user->refresh()))->toBe('lifetime');
    });

    it('takes no discount codes while payments are off, and has no redeem box without plan limits', function (): void {
        $user = candidate();
        $discount = oneCode(CodeBatch::DISCOUNT, 10);
        config(['cashier.secret' => null]);

        Livewire::actingAs($user)->test(RedeemCode::class)->set('code', $discount)->call('redeem')->assertSee("Discount codes can't be used here, as payments are turned off.");

        config(['plans.limits' => false]);
        $this->actingAs($user)->get(route('settings'))->assertDontSee('Have a code?');
    });
});

describe('Discount codes', function (): void {
    it('takes the percentage off the next checkout, with one Stripe coupon per batch', function (): void {
        $user = candidate();
        $code = oneCode(CodeBatch::DISCOUNT, 20, uses: 10);
        expect(Codes::redeem($user, $code))->toBe('Code redeemed: 20% off your next payment.');
        $this->actingAs($user)->get(route('settings'))->assertSee("Code {$code}: 20% off your next payment.");

        $this->post(route('billing.checkout', 'pro'))->assertRedirect('https://checkout.stripe.com/c/pay/cs_test');

        $coupons = collect($this->stripe->requests)->where(1, '/v1/coupons');
        $session = $this->stripe->session();
        expect($coupons)->toHaveCount(1)
            ->and($coupons->first()[2])->toMatchArray(['percent_off' => 20.0, 'duration' => 'once', 'name' => 'Discount code'])
            ->and($session['discounts'])->toBe([['coupon' => 'coupon_test']])
            ->and($session['metadata'])->toBe(['code_redemption' => (string) Codes::openDiscount($user)?->id])
            ->and(CodeBatch::query()->sole()->stripe_coupon)->toBe('coupon_test');

        // The next person with a code from the batch gets the same coupon, on Lifetime too.
        $this->stripe->requests = [];
        $other = candidate();
        Codes::redeem($other, $code);
        $this->actingAs($other)->post(route('billing.checkout', 'lifetime'));
        expect(collect($this->stripe->requests)->where(1, '/v1/coupons'))->toHaveCount(0)
            ->and($this->stripe->session()['metadata'])->toBe(['plan' => 'lifetime', 'code_redemption' => (string) Codes::openDiscount($other)?->id])
            ->and($this->stripe->session()['discounts'])->toBe([['coupon' => 'coupon_test']]);
    });

    it('is used once Stripe confirms the payment, and waits through an unpaid checkout', function (): void {
        $user = candidate();
        $user->forceFill(['stripe_id' => 'cus_test'])->save();
        Codes::redeem($user, oneCode(CodeBatch::DISCOUNT, 20));
        $redemption = Codes::openDiscount($user);
        $session = fn (string $status): array => stripeEvent('checkout.session.completed', ['id' => 'cs_test', 'object' => 'checkout.session', 'mode' => 'subscription', 'payment_status' => $status, 'metadata' => ['code_redemption' => (string) $redemption?->id]]);

        stripeWebhook($session('unpaid'))->assertOk();
        expect($redemption?->fresh()?->used_at)->toBeNull();

        stripeWebhook($session('paid'))->assertOk();
        expect($redemption?->fresh()?->used_at)->not->toBeNull()
            ->and(Codes::openDiscount($user))->toBeNull();
    });

    it("marks only the paying person's own discount as used", function (): void {
        $payer = candidate();
        $payer->forceFill(['stripe_id' => 'cus_test'])->save();
        $other = candidate();
        Codes::redeem($other, oneCode(CodeBatch::DISCOUNT, 20));

        stripeWebhook(stripeEvent('checkout.session.completed', ['id' => 'cs_test', 'object' => 'checkout.session', 'mode' => 'payment', 'payment_status' => 'paid', 'metadata' => ['code_redemption' => (string) Codes::openDiscount($other)?->id]]))->assertOk();

        expect(Codes::openDiscount($other))->not->toBeNull();
    });
});
