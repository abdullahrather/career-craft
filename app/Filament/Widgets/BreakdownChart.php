<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Admin\Access;
use Filament\Widgets\ChartWidget;

/** A horizontal bar chart of people per group, such as per industry. */
abstract class BreakdownChart extends ChartWidget
{
    protected ?string $maxHeight = '320px';

    /** @var array<int|string, int>|null The counts, worked out once per render. */
    private ?array $rows = null;

    public static function canView(): bool
    {
        return auth()->user()?->can(Access::METRICS) ?? false;
    }

    /** @return array<int|string, int> Group => people. */
    abstract protected function counts(): array;

    /** @return array<int|string, int> */
    protected function rows(): array
    {
        return $this->rows ??= $this->counts();
    }

    /** Says so when there is no one to show, rather than an empty chart. */
    public function getDescription(): ?string
    {
        $none = __('No one yet.');

        return $this->rows() === [] && is_string($none) ? $none : null;
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /** @return array<string, mixed> */
    protected function getData(): array
    {
        $counts = $this->rows();

        return [
            'labels' => array_map(strval(...), array_keys($counts)),
            'datasets' => [['label' => __('People'), 'data' => array_values($counts), 'backgroundColor' => '#0d9488']],
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
