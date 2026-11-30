<?php

declare(strict_types=1);

namespace App\Filament\Resources\SupportTickets;

use App\Admin\Access;
use App\Filament\Resources\SupportTickets\Pages\ListSupportTickets;
use App\Filament\Resources\SupportTickets\Pages\ViewSupportTicket;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The questions people sent, those waiting for the team first. A ticket is answered, given
 * to someone and closed from its page; people open them in the app, so there is no "create".
 */
final class SupportTicketResource extends Resource
{
    protected static ?string $model = SupportTicket::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLifebuoy;

    protected static ?int $navigationSort = 15;

    protected static ?string $recordTitleAttribute = 'subject';

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('support ticket');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Support tickets');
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

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'assignee']))
            ->defaultSort('last_message_at', 'desc')
            ->columns([
                TextColumn::make('subject')->label(__('Subject'))->searchable()->wrap(),
                TextColumn::make('user.name')->label(__('From'))
                    ->description(fn (SupportTicket $record): string => $record->user->email)
                    ->searchable(['name', 'email']),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (string $state): string => SupportTicket::statuses()[$state] ?? $state)
                    ->color(fn (string $state): string => self::statusColor($state)),
                TextColumn::make('assignee.name')->label(__('Assigned to'))->placeholder(__('Nobody')),
                TextColumn::make('last_message_at')->label(__('Last message'))->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->options(SupportTicket::statuses())->default(SupportTicket::OPEN),
                SelectFilter::make('assignee')->label(__('Assigned to'))
                    ->options(['me' => __('Me'), 'nobody' => __('Nobody')])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'me' => $query->where('assignee_id', auth()->id()),
                        'nobody' => $query->whereNull('assignee_id'),
                        default => $query,
                    }),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->schema([
                TextEntry::make('user.name')->label(__('From'))->helperText(fn (SupportTicket $record): string => $record->user->email),
                TextEntry::make('status')->label(__('Status'))->badge()->formatStateUsing(fn (string $state): string => SupportTicket::statuses()[$state] ?? $state)->color(fn (string $state): string => self::statusColor($state)),
                TextEntry::make('assignee.name')->label(__('Assigned to'))->placeholder(__('Nobody')),
            ]),
            RepeatableEntry::make('messages')->label(__('Messages'))->columnSpanFull()->schema([
                TextEntry::make('author.name')->hiddenLabel()
                    ->state(fn (SupportMessage $record): string => ($record->author->name ?? __('Deleted account')).($record->from_team ? ' · '.__('Team') : ''))
                    ->helperText(fn (SupportMessage $record): string => $record->created_at->translatedFormat('j M Y, H:i'))
                    ->weight('semibold'),
                TextEntry::make('body')->hiddenLabel()
                    // Line breaks as written; the text itself is escaped.
                    ->formatStateUsing(fn (string $state): string => nl2br(e($state)))
                    ->html(),
            ]),
        ]);
    }

    /** Waiting for the team stands out; answered and closed ones need nothing from it. */
    public static function statusColor(string $status): string
    {
        return match ($status) {
            SupportTicket::OPEN => 'warning',
            SupportTicket::ANSWERED => 'success',
            default => 'gray',
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSupportTickets::route('/'),
            'view' => ViewSupportTicket::route('/{record}'),
        ];
    }
}
