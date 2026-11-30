<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Admin\Metrics;
use App\Models\CodeBatch;

/** People who came through each batch of codes. */
final class CodeCohortChart extends BreakdownChart
{
    protected static ?int $sort = 5;

    public function getHeading(): string
    {
        return __('People by code batch');
    }

    protected function counts(): array
    {
        $counts = [];
        foreach (Metrics::codeCohort() as $row) {
            $counts[$row['batch'].' ('.($row['kind'] === CodeBatch::LIFETIME ? __('Lifetime') : __('Discount')).')'] = $row['people'];
        }

        return $counts;
    }
}
