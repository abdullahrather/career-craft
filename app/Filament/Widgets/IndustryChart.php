<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Admin\Metrics;

/** People per industry they gave in their profile. */
final class IndustryChart extends BreakdownChart
{
    protected static ?int $sort = 4;

    public function getHeading(): string
    {
        return __('People by industry');
    }

    protected function counts(): array
    {
        return Metrics::industries();
    }
}
