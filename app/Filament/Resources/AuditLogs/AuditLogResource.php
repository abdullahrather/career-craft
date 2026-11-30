<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuditLogs;

use App\Admin\Access;
use App\Admin\Flags;
use App\Billing\Plans;
use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Models\AuditLog;
use App\Models\SupportTicket;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

/** What the team did, newest first: who, what, to whom, when and from where. It can only be read. */
final class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 40;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('entry');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Audit log');
    }

    public static function getNavigationLabel(): string
    {
        return __('Audit log');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can(Access::AUDIT) ?? false;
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['actor', 'subject']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('When'))->dateTime()->sortable(),
                TextColumn::make('actor.name')->label(__('Who'))->placeholder(__('Deleted account'))
                    ->description(fn (AuditLog $record): ?string => $record->actor?->email)
                    ->searchable(['name', 'email']),
                TextColumn::make('action')->label(__('What'))->formatStateUsing(fn (string $state): string => AuditLog::actions()[$state] ?? $state),
                TextColumn::make('subject')->label(__('To whom'))
                    ->state(fn (AuditLog $record): ?string => match (true) {
                        $record->subject instanceof User => "{$record->subject->name} ({$record->subject->email})",
                        $record->subject instanceof Role => Access::roleLabel($record->subject->name),
                        $record->subject instanceof SupportTicket => "#{$record->subject->id} {$record->subject->subject}",
                        default => null,
                    })
                    ->placeholder('–'),
                TextColumn::make('details')->label(__('Details'))->state(fn (AuditLog $record): string => self::details($record))->wrap(),
                TextColumn::make('ip')->label(__('IP address'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('action')->label(__('What'))->options(AuditLog::actions()),
                SelectFilter::make('actor')->label(__('Who'))->relationship('actor', 'name')->searchable(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAuditLogs::route('/')];
    }

    /** An entry's details in a line: "Free → Pro", or the roles or permissions it set. */
    private static function details(AuditLog $record): string
    {
        $details = $record->details;
        $text = fn (mixed $value): string => is_string($value) ? $value : '';
        $plan = fn (mixed $plan): string => is_string($plan) ? (Plans::names()[$plan] ?? $plan) : '–';

        return match ($record->action) {
            AuditLog::PLAN_CHANGED => $plan($details['from'] ?? null).' → '.$plan($details['to'] ?? null),
            AuditLog::ROLES_CHANGED => self::list($details['from'] ?? [], Access::roleLabel(...)).' → '.self::list($details['to'] ?? [], Access::roleLabel(...)),
            AuditLog::ROLE_SAVED => Access::roleLabel($text($details['name'] ?? null)).': '.self::list($details['permissions'] ?? [], fn (string $permission): string => Access::permissions()[$permission] ?? $permission),
            AuditLog::ROLE_DELETED => Access::roleLabel($text($details['name'] ?? null)),
            AuditLog::COACHING_STARTED => $text($details['workspace'] ?? null),
            AuditLog::TICKET_ASSIGNED => is_string($details['to'] ?? null) ? $details['to'] : __('Nobody'),
            AuditLog::TICKET_STATUS_CHANGED => (SupportTicket::statuses()[$text($details['from'] ?? null)] ?? '–').' → '.(SupportTicket::statuses()[$text($details['to'] ?? null)] ?? '–'),
            AuditLog::FLAG_CHANGED => (Flags::features()[$text($details['feature'] ?? null)]['name'] ?? $text($details['feature'] ?? null)).': '.(Flags::states()[$text($details['from'] ?? null)] ?? '–').' → '.(Flags::states()[$text($details['to'] ?? null)] ?? '–'),
            default => '',
        };
    }

    /**
     * Names from an entry's details, each as $label shows it, or a dash for none.
     *
     * @param  callable(string): string  $label
     */
    private static function list(mixed $items, callable $label): string
    {
        $labels = array_map(fn (string $item): string => $label($item), Access::names(is_array($items) ? $items : []));

        return $labels === [] ? '–' : implode(', ', $labels);
    }
}
