<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Admin\Access;
use App\Admin\Metrics;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Sign-ups, active people and the code cohort at a glance, at the top of the admin dashboard. */
final class PlatformStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return auth()->user()?->can(Access::METRICS) ?? false;
    }

    protected function getStats(): array
    {
        return [
            Stat::make(__('Sign-ups today'), Metrics::signups(today()))
                ->description(__(':count in the last 7 days', ['count' => Metrics::signups(today()->subDays(6))])),
            Stat::make(__('Sign-ups in 30 days'), Metrics::signups(today()->subDays(29)))
                ->description(__(':count people in all', ['count' => Metrics::signups()])),
            Stat::make(__('Active today'), Metrics::active(today()))
                ->description(__(':count in the last 7 days', ['count' => Metrics::active(today()->subDays(6))])),
            Stat::make(__('Came with a code'), Metrics::codePeople())
                ->description(__('People who redeemed a code')),
        ];
    }
}
