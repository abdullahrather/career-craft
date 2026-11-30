<?php

declare(strict_types=1);

namespace App\Admin;

use App\Models\AuditLog;
use App\Models\FeatureFlag;
use App\Models\User;
use Illuminate\Support\Once;
use Laravel\Pennant\Feature;

/**
 * The parts of the app that can be switched off, and for whom each is on: everyone, only
 * the team (to try something before everyone gets it), or nobody. Switched in the admin
 * panel; Pennant (Feature::active, the feature middleware and @feature) asks allows().
 */
final class Flags
{
    public const string DISCOVER = 'discover';

    public const string APPLY_QUEUE = 'apply-queue';

    public const string PORTFOLIO = 'portfolio';

    public const string INTERVIEW_PREP = 'interview-prep';

    public const string INSIGHTS = 'insights';

    public const string EXTENSION = 'extension';

    public const string EVERYONE = 'everyone';

    public const string TEAM = 'team';

    public const string NOBODY = 'nobody';

    /** @return array<string, array{name: string, description: string}> Each part, with what switching it off hides. */
    public static function features(): array
    {
        return [
            self::DISCOVER => ['name' => __('Find jobs'), 'description' => __('Job search across the job sources, company boards, saved searches and their alert emails.')],
            self::APPLY_QUEUE => ['name' => __('Apply queue'), 'description' => __('Queuing jobs to get a tailored CV and letter ready for each.')],
            self::PORTFOLIO => ['name' => __('Portfolio'), 'description' => __('The portfolio editor and the public portfolio pages.')],
            self::INTERVIEW_PREP => ['name' => __('Interview prep'), 'description' => __('Practice questions and mock interviews for an application.')],
            self::INSIGHTS => ['name' => __('Insights'), 'description' => __('The statistics about the job search.')],
            self::EXTENSION => ['name' => __('Browser extension'), 'description' => __('The browser extension and the settings card that connects it.')],
        ];
    }

    /** @return array<string, string> */
    public static function states(): array
    {
        return [self::EVERYONE => __('Everyone'), self::TEAM => __('Team only'), self::NOBODY => __('Nobody')];
    }

    /** Who a part is on for; on for everyone until it is switched. */
    public static function state(string $feature): string
    {
        // Read once per request: every page asks about several parts.
        $states = once(fn (): array => FeatureFlag::query()->pluck('state', 'name')->all());
        $state = $states[$feature] ?? null;

        return is_string($state) && array_key_exists($state, self::states()) ? $state : self::EVERYONE;
    }

    /** Whether a part is on for someone, or for a visitor who isn't signed in. */
    public static function allows(string $feature, ?User $user): bool
    {
        return match (self::state($feature)) {
            self::TEAM => $user?->isStaff() ?? false,
            self::NOBODY => false,
            default => true,
        };
    }

    /** Switches a part for everyone, the team or nobody, and logs the change. */
    public static function set(string $feature, string $state): void
    {
        $before = self::state($feature);
        if (! array_key_exists($feature, self::features()) || ! array_key_exists($state, self::states()) || $before === $state) {
            return;
        }
        FeatureFlag::query()->updateOrCreate(['name' => $feature], ['state' => $state]);
        AuditLog::record(AuditLog::FLAG_CHANGED, null, ['feature' => $feature, 'from' => $before, 'to' => $state]);
        // The new state applies within this request too.
        Once::flush();
        Feature::flushCache();
    }
}
