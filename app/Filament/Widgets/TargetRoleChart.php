<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Admin\Metrics;

/** People per role they do or want, from their profile headline. */
final class TargetRoleChart extends BreakdownChart
{
    protected static ?int $sort = 5;

    public function getHeading(): string
    {
        return __('People by target role');
    }

    protected function counts(): array
    {
        return Metrics::targetRoles();
    }
}
