<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Admin\Access;
use App\Models\AiUsage;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * AI use and cost per person, provider and model, for this month, last month or all time.
 * Costs come from the token prices set when each request was made.
 */
final class AiUsageReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'ai-usage';

    protected string $view = 'filament.pages.ai-usage-report';

    public static function canAccess(): bool
    {
        return auth()->user()?->can(Access::AI_USAGE) ?? false;
    }

    public static function getNavigationLabel(): string
    {
        return __('AI usage');
    }

    public function getTitle(): string
    {
        return __('AI usage');
    }

    public function table(Table $table): Table
    {
        return $table
            // One row per person, provider and model; min(id) gives each row a key.
            ->query(AiUsage::query()
                ->with('user')
                ->selectRaw('min(id) as id, user_id, provider, model, count(*) as requests, sum(input_tokens) as input_total, sum(output_tokens) as output_total, sum(cost) as cost_total')
                ->groupBy('user_id', 'provider', 'model'))
            ->defaultSort('cost_total', 'desc')
            // Filament would also sort by ai_usages.id, which a grouped query can't.
            ->defaultKeySort(false)
            ->columns([
                // The email under the name tells apart people with the same name.
                TextColumn::make('user.name')->label(__('User'))->placeholder(__('Deleted account'))->description(fn (AiUsage $record): ?string => $record->user?->email),
                TextColumn::make('provider')->label(__('Provider')),
                TextColumn::make('model')->label(__('Model')),
                TextColumn::make('requests')->label(__('Requests'))->numeric()->sortable(),
                TextColumn::make('input_total')->label(__('Tokens in'))->numeric()->sortable(),
                TextColumn::make('output_total')->label(__('Tokens out'))->numeric()->sortable(),
                TextColumn::make('cost_total')->label(__('Cost'))->money('USD', decimalPlaces: 4)->sortable(),
            ])
            ->filters([
                SelectFilter::make('period')
                    ->label(__('Period'))
                    ->options(['month' => __('This month'), 'last_month' => __('Last month'), 'all' => __('All time')])
                    ->default('month')
                    ->selectablePlaceholder(false)
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? 'month') {
                        // From the start of last month up to, not including, the start of this one.
                        'last_month' => $query->where('created_at', '>=', now()->subMonthNoOverflow()->startOfMonth())->where('created_at', '<', now()->startOfMonth()),
                        'all' => $query,
                        default => $query->where('created_at', '>=', now()->startOfMonth()),
                    }),
            ])
            ->emptyStateHeading(__('No AI requests in this period'));
    }
}
