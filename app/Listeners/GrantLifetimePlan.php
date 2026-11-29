<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use Illuminate\Support\Arr;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Events\WebhookReceived;

/**
 * Puts a person on the Lifetime plan when Stripe confirms they paid for it: at once for a
 * card, or later for a payment method that takes time, such as a bank transfer.
 */
final class GrantLifetimePlan
{
    public function handle(WebhookReceived $event): void
    {
        $payload = $event->payload;
        if (! in_array($payload['type'] ?? null, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            return;
        }

        $session = Arr::get($payload, 'data.object');
        if (! is_array($session) || Arr::get($session, 'mode') !== 'payment' || Arr::get($session, 'payment_status') !== 'paid' || Arr::get($session, 'metadata.plan') !== 'lifetime') {
            return;
        }

        $customer = Arr::get($session, 'customer');
        $user = Cashier::findBillable(is_string($customer) ? $customer : null);
        if ($user instanceof User) {
            $user->forceFill(['plan' => 'lifetime'])->save();
        }
    }
}
