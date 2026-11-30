<?php

declare(strict_types=1);

namespace App\Filament\Resources\Feedback;

use App\Admin\Access;
use App\Filament\Resources\Feedback\Pages\ListFeedback;
use App\Models\Feedback;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** What people told the team from the app, newest first. It is read, not answered, and can be deleted once dealt with. */
final class FeedbackResource extends Resource
{
    protected static ?string $model = Feedback::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?int $navigationSort = 16;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('feedback');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Feedback');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can(Access::TICKETS) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('When'))->since()->sortable(),
                TextColumn::make('kind')->label(__('Kind'))->badge()
                    ->formatStateUsing(fn (string $state): string => Feedback::kinds()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'problem' => 'danger',
                        'praise' => 'success',
                        default => 'info',
                    }),
                TextColumn::make('message')->label(__('Feedback'))->searchable()->wrap(),
                TextColumn::make('user.name')->label(__('From'))
                    ->description(fn (Feedback $record): string => $record->user->email)
                    ->searchable(['name', 'email']),
            ])
            ->filters([
                SelectFilter::make('kind')->label(__('Kind'))->options(Feedback::kinds()),
            ])
            ->recordActions([DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListFeedback::route('/')];
    }
}
