<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles;

use App\Admin\Access;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Models\AuditLog;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;
use Spatie\Permission\Models\Role;

/**
 * The team's roles and what each may do. Admin always has every permission, so it can't
 * be changed or deleted; other roles are sets of the permissions in App\Admin\Access.
 */
final class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 30;

    public static function getModelLabel(): string
    {
        return __('role');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Roles');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can(Access::ROLES) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return self::canViewAny() && $record instanceof Role && $record->name !== Access::ADMIN;
    }

    public static function canDelete(Model $record): bool
    {
        return self::canEdit($record);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required()
                    ->maxLength(50)
                    ->notIn([Access::ADMIN])
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('guard_name', 'web')),
                CheckboxList::make('permissions')
                    ->label(__('What this role may do'))
                    ->options(Access::permissions())
                    // Only what the signed-in person may do themselves, so no one adds rights to a role they have.
                    ->disableOptionWhen(fn (string $value): bool => ! in_array($value, Access::grantable(auth()->user() instanceof User ? auth()->user() : null), true))
                    ->columns(2),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('permissions')->withCount('users'))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('name')->label(__('Role'))->formatStateUsing(fn (string $state): string => Access::roleLabel($state)),
                TextColumn::make('permissions')->label(__('May'))
                    ->state(fn (Role $record): array => $record->name === Access::ADMIN
                        ? [__('Everything')]
                        : $record->permissions->map(fn ($permission): string => Access::permissions()[$permission->name] ?? $permission->name)->all())
                    ->badge()
                    ->wrap(),
                TextColumn::make('users_count')->label(__('People'))->numeric(),
            ])
            ->recordActions([
                EditAction::make(),
                // Admins pass every permission check, so Admin is kept from deletion here, not only by permission.
                DeleteAction::make()
                    ->visible(fn (Role $record): bool => self::canDelete($record))
                    ->before(fn (Role $record, DeleteAction $action) => self::canDelete($record) ? null : $action->cancel())
                    ->after(fn (Role $record) => AuditLog::record(AuditLog::ROLE_DELETED, null, ['name' => $record->name])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }

    /**
     * Saves a role's name and permissions, and logs it.
     *
     * @param  array<string, mixed>  $data
     */
    public static function save(Role $role, array $data): Role
    {
        $role->name = is_string($data['name'] ?? null) ? $data['name'] : $role->name;
        $role->guard_name = 'web';
        $role->save();
        // What the person may hand on is set as asked; any other permission stays as the role had it.
        $grantable = Access::grantable(auth()->user() instanceof User ? auth()->user() : null);
        $wanted = Access::names(is_array($data['permissions'] ?? null) ? $data['permissions'] : []);
        $had = $role->exists ? Access::names($role->permissions->pluck('name')) : [];
        $permissions = array_values(array_filter(array_keys(Access::permissions()), fn (string $permission): bool => in_array($permission, in_array($permission, $grantable, true) ? $wanted : $had, true)));
        $role->syncPermissions($permissions);
        AuditLog::record(AuditLog::ROLE_SAVED, $role, ['name' => $role->name, 'permissions' => $permissions]);

        return $role;
    }
}
