<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Admin\Access;
use App\Admin\Metrics;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

/** Sign-ups against people active each day, over the last 30 days. */
final class SignupsChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        return auth()->user()?->can(Access::METRICS) ?? false;
    }

    public function getHeading(): string
    {
        return __('Sign-ups and active people, last 30 days');
    }

    protected function getType(): string
    {
        return 'line';
    }

    /** @return array<string, mixed> */
    protected function getData(): array
    {
        $daily = Metrics::daily();

        return [
            'labels' => array_map(fn (string $day): string => Carbon::parse($day)->translatedFormat('j M'), $daily['days']),
            'datasets' => [
                ['label' => __('Sign-ups'), 'data' => $daily['signups'], 'borderColor' => '#0d9488', 'backgroundColor' => '#0d9488'],
                ['label' => __('Active people'), 'data' => $daily['active'], 'borderColor' => '#d97706', 'backgroundColor' => '#d97706'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return ['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
