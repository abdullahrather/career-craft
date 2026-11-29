<?php

declare(strict_types=1);

/*
 * The plans and what each allows. Limits only apply when PLAN_LIMITS is true, so an
 * installation run for oneself has none. Null means no limit.
 *
 * - ai_credits: AI requests a month; every request to the AI uses one.
 * - tailored_cvs: CVs tailored to a job a month, from the job page or the apply queue.
 * - apply_queue: jobs waiting in the apply queue at once.
 */
return [
    'limits' => (bool) env('PLAN_LIMITS', false),

    'plans' => [
        'free' => ['ai_credits' => 150, 'tailored_cvs' => 3, 'apply_queue' => 5],
        'pro' => ['ai_credits' => 2000, 'tailored_cvs' => null, 'apply_queue' => 50],
        'lifetime' => ['ai_credits' => 2000, 'tailored_cvs' => null, 'apply_queue' => 50],
    ],

    // The Stripe prices people pay with: Pro as a monthly subscription, Lifetime once.
    // Paying is offered when these and STRIPE_SECRET are set, and limits are on.
    'prices' => [
        'pro' => env('STRIPE_PRICE_PRO'),
        'lifetime' => env('STRIPE_PRICE_LIFETIME'),
    ],
];
