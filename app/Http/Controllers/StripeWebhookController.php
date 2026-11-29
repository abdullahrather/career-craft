<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Laravel\Cashier\Http\Controllers\WebhookController;

/**
 * Stripe's webhooks, handled by Cashier. Cashier checks their signature only when a
 * signing secret is set; without one, anyone could post a made-up payment, so nothing is
 * accepted until STRIPE_WEBHOOK_SECRET is set.
 */
final class StripeWebhookController extends WebhookController
{
    public function __construct()
    {
        if (blank(config('cashier.webhook.secret'))) {
            $this->middleware(fn () => abort(403, 'Set STRIPE_WEBHOOK_SECRET to accept Stripe webhooks.'));

            return;
        }

        parent::__construct();
    }
}
