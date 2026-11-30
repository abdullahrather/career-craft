<?php

declare(strict_types=1);

namespace App\Filament\Resources\Workspaces;

use App\Admin\Access;
use App\Filament\Resources\Workspaces\Pages\EditWorkspace;
use App\Filament\Resources\Workspaces\Pages\ListWorkspaces;
use App\Models\Workspace;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** The coaches' workspaces, with how many coach seats each may use. People start them in the app. */
final class WorkspaceResource extends Resource
{
    protected static ?string $model = Workspace::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 12;

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('workspace');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Workspaces');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can(Access::VIEW_USERS) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can(Access::MANAGE_USERS) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextInput::make('seats')->label(__('Coach seats'))->helperText(__('How many coaches the workspace may have, the owner included.'))
                    ->numeric()->integer()->required()->minValue(1)->maxValue(500),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['members', 'candidates']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('Name'))->searchable()->wrap(),
                TextColumn::make('owner')->label(__('Owner'))
                    ->state(fn (Workspace $record): ?string => $record->members()->wherePivot('role', Workspace::OWNER)->first()?->email),
                TextColumn::make('members_count')->label(__('Coaches'))
                    ->formatStateUsing(fn (int $state, Workspace $record): string => __(':taken of :seats seats', ['taken' => $state, 'seats' => $record->seats])),
                TextColumn::make('candidates_count')->label(__('Candidates'))->numeric(),
                TextColumn::make('created_at')->label(__('Started'))->since()->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkspaces::route('/'),
            'edit' => EditWorkspace::route('/{record}/edit'),
        ];
    }
}
