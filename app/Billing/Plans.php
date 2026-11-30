<?php

declare(strict_types=1);

namespace App\Billing;

use App\Models\AiUsage;
use App\Models\JobPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Cashier\Subscription;

/**
 * What each plan allows (see config/plans.php), how much of it a person has used, and
 * the message to show when they reach a limit. Months start on the 1st.
 */
final class Plans
{
    public const array NAMES = ['free', 'pro', 'lifetime'];

    /** Whether limits apply on this installation. */
    public static function enabled(): bool
    {
        return (bool) config('plans.limits');
    }

    /**
     * Whether people can pay for a plan here: limits are on, and Stripe, its webhook signing
     * secret (without which payments couldn't be confirmed) and both prices are set.
     */
    public static function billing(): bool
    {
        return self::enabled() && filled(config('cashier.secret')) && filled(config('cashier.webhook.secret')) && filled(self::price('pro')) && filled(self::price('lifetime'));
    }

    /** The Stripe price for Pro or Lifetime. */
    public static function price(string $plan): ?string
    {
        $price = config("plans.prices.{$plan}");

        return is_string($price) && $price !== '' ? $price : null;
    }

    /**
     * The plan the person is on now: Lifetime once bought, Pro while a subscription is
     * active (including the rest of a cancelled month), or the plan set on the account.
     */
    public static function of(User $user): string
    {
        if ($user->plan === 'lifetime') {
            return 'lifetime';
        }

        return $user->subscribed() ? 'pro' : $user->plan;
    }

    /**
     * Narrows a query of people to those on a plan, by the same rule as of(): Lifetime first,
     * then Pro by the account or by an active subscription, otherwise Free.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public static function whereOn(Builder $query, string $plan): Builder
    {
        // Cashier's own rule for an active subscription, including the rest of a cancelled month.
        $subscribed = function (Builder $subscriptions): void {
            $subscriptions->where('type', 'default');
            (new Subscription)->scopeActive($subscriptions);
        };

        return match ($plan) {
            'lifetime' => $query->where('plan', 'lifetime'),
            'pro' => $query->where('plan', '!=', 'lifetime')->where(fn (Builder $pro) => $pro->where('plan', 'pro')->orWhereHas('subscriptions', $subscribed)),
            default => $query->where('plan', 'free')->whereDoesntHave('subscriptions', $subscribed),
        };
    }

    /** Whether the person's Pro subscription will charge again: subscribed, and not cancelled. */
    public static function renewing(User $user): bool
    {
        return $user->subscribed() && $user->subscription()?->onGracePeriod() !== true;
    }

    /** @return array<string, string> */
    public static function names(): array
    {
        return ['free' => __('Free'), 'pro' => __('Pro'), 'lifetime' => __('Lifetime')];
    }

    /**
     * The person's limits, or none when limits are off.
     *
     * @return array{ai_credits: int|null, tailored_cvs: int|null, apply_queue: int|null}
     */
    public static function limits(User $user): array
    {
        if (! self::enabled()) {
            return ['ai_credits' => null, 'tailored_cvs' => null, 'apply_queue' => null];
        }
        $plans = (array) config('plans.plans');
        $plan = (array) ($plans[self::of($user)] ?? $plans['free'] ?? []);
        $limit = fn (string $key): ?int => is_numeric($plan[$key] ?? null) ? (int) $plan[$key] : null;

        return ['ai_credits' => $limit('ai_credits'), 'tailored_cvs' => $limit('tailored_cvs'), 'apply_queue' => $limit('apply_queue')];
    }

    /**
     * Tailored CVs count from the moment a job is queued: its CV is made later, in the
     * background, and queueing several at once mustn't get past the limit.
     *
     * @return array{ai_credits: int, tailored_cvs: int, apply_queue: int}
     */
    public static function used(User $user): array
    {
        $made = DB::table('tailored_cvs')->where('user_id', $user->id)->where('created_at', '>=', now()->startOfMonth())->count();
        $waiting = $user->applyQueueItems()
            ->whereNull('resume_id')->whereNull('skipped_at')->whereNull('error')
            ->whereHas('jobPost', fn (Builder $query) => $query->where('status', '!=', JobPost::FAILED))
            ->count();

        return [
            'ai_credits' => AiUsage::query()->where('user_id', $user->id)->where('created_at', '>=', now()->startOfMonth())->count(),
            'tailored_cvs' => $made + $waiting,
            'apply_queue' => $user->applyQueueItems()->whereNull('approved_at')->whereNull('skipped_at')->count(),
        ];
    }

    public static function recordTailoredCv(User $user): void
    {
        DB::table('tailored_cvs')->insert(['user_id' => $user->id, 'created_at' => now()]);
    }

    /** Why the person can't use the AI now, or null when they can. */
    public static function aiCreditsReached(User $user): ?string
    {
        $limit = self::limits($user)['ai_credits'];
        if ($limit === null || self::used($user)['ai_credits'] < $limit) {
            return null;
        }

        return __('You have used the :count AI credits in your plan this month. They start again on :date.', ['count' => $limit, 'date' => self::nextMonth()]);
    }

    /** Why the person can't tailor another CV now, or null when they can. */
    public static function tailoredCvsReached(User $user): ?string
    {
        $limit = self::limits($user)['tailored_cvs'];

        return $limit !== null && self::used($user)['tailored_cvs'] >= $limit
            ? trans_choice('{1} Your plan includes 1 tailored CV a month, and you have made it. You can tailor more on :date.|[2,*] Your plan includes :count tailored CVs a month, and you have made them all. You can tailor more on :date.', $limit, ['date' => self::nextMonth()])
            : null;
    }

    /** Why the person can't queue another job now, or null when they can. */
    public static function applyQueueReached(User $user): ?string
    {
        $limit = self::limits($user)['apply_queue'];

        return $limit !== null && self::used($user)['apply_queue'] >= $limit
            ? trans_choice('{1} Your plan holds 1 job in the apply queue at a time. Approve or skip it first.|[2,*] Your plan holds :count jobs in the apply queue at a time. Approve or skip some first.', $limit)
            : null;
    }

    private static function nextMonth(): string
    {
        return now()->addMonthNoOverflow()->startOfMonth()->translatedFormat('j F');
    }
}
