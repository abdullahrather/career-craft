<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Billing\Codes;
use App\Models\User;
use Illuminate\Support\Arr;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Events\WebhookReceived;

/**
 * Marks a redeemed discount code as used once Stripe confirms the checkout it was applied
 * to was paid: at once for a card, or later for a payment method that takes time. A
 * checkout that was abandoned leaves the discount for the next one.
 */
final class MarkCodeUsed
{
    public function handle(WebhookReceived $event): void
    {
        $payload = $event->payload;
        if (! in_array($payload['type'] ?? null, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            return;
        }

        $session = Arr::get($payload, 'data.object');
        $redemption = is_array($session) ? Arr::get($session, 'metadata.code_redemption') : null;
        if (! is_numeric($redemption) || Arr::get($session, 'payment_status') !== 'paid') {
            return;
        }

        $customer = Arr::get($session, 'customer');
        $user = Cashier::findBillable(is_string($customer) ? $customer : null);
        if ($user instanceof User) {
            Codes::markUsed($user, (int) $redemption);
        }
    }
}
