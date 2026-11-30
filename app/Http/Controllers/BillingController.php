<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Billing\Codes;
use App\Billing\Plans;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Stripe\Exception\ApiErrorException;

/**
 * Paying for a plan through Stripe: Checkout for Pro (monthly) and Lifetime (once), and
 * Stripe's billing page to change the card, cancel or download invoices. The plan itself
 * changes when Stripe confirms the payment by webhook, not when the person comes back.
 */
final class BillingController
{
    public function checkout(Request $request, string $plan): RedirectResponse
    {
        $user = $this->user($request);
        $current = Plans::of($user);
        if ($current === 'lifetime' || $current === $plan) {
            return to_route('settings')->with('error', __('You are on this plan already.'));
        }
        // A cancelled Pro won't charge again, so Lifetime can be bought before its month ends.
        if (Plans::renewing($user)) {
            return to_route('settings')->with('error', __('Cancel Pro in billing first, then buy Lifetime.'));
        }

        $options = [
            'success_url' => route('billing.done'),
            'cancel_url' => route('settings'),
            // VAT is worked out from the address, so Stripe keeps the one entered in Checkout.
            'customer_update' => ['address' => 'auto'],
        ];
        // A redeemed discount code takes its percentage off this payment; the webhook marks it used once paid.
        $discount = Codes::openDiscount($user);
        $metadata = $discount !== null ? ['code_redemption' => (string) $discount->id] : [];
        try {
            $coupon = $discount !== null ? Codes::coupon($discount) : null;
            $checkout = $plan === 'pro'
                ? $user->newSubscription('default', (string) Plans::price('pro'))->withCoupon($coupon)->checkout($metadata !== [] ? [...$options, 'metadata' => $metadata] : $options)
                // Lifetime is paid once; the webhook looks for this metadata.
                : $user->withCoupon($coupon)->checkout([(string) Plans::price('lifetime') => 1], [...$options, 'invoice_creation' => ['enabled' => true], 'metadata' => ['plan' => 'lifetime', ...$metadata]]);
        } catch (ApiErrorException $exception) {
            report($exception);

            return to_route('settings')->with('error', __('The payment could not be started. Try again in a moment.'));
        }

        return $checkout->redirect();
    }

    /** Stripe's billing page, for a person who has paid before. */
    public function portal(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless($user->hasStripeId(), 404);

        try {
            return $user->redirectToBillingPortal(route('settings'));
        } catch (ApiErrorException $exception) {
            report($exception);

            return to_route('settings')->with('error', __('The billing page could not be opened. Try again in a moment.'));
        }
    }

    public function done(): RedirectResponse
    {
        return to_route('settings')->with('status', __('Thank you. Your plan changes as soon as Stripe confirms the payment, usually within seconds.'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_unless(Plans::billing(), 404);

        return $user;
    }
}
