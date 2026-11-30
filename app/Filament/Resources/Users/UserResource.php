<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users;

use App\Admin\Access;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

/**
 * The people with an account: their plan, AI use and roles, and signing in as them to
 * help. Accounts are made by signing up, so there is no "create", and deleting
 * one belongs with the privacy tools.
 */
final class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('user');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Users');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can(Access::VIEW_USERS) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can(Access::MANAGE_USERS) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    /**
     * Whether the signed-in team member may sign in as this person: with the permission, and
     * never as themselves or as anyone on the team, whose rights they would borrow.
     */
    public static function canImpersonate(User $user): bool
    {
        return (auth()->user()?->can(Access::IMPERSONATE) ?? false) && ! $user->isStaff() && $user->isNot(auth()->user());
    }

    /** The link that starts signing in as the person: signed, so only the panel can make it, and short-lived. */
    public static function impersonationUrl(User $user): string
    {
        return URL::temporarySignedRoute('impersonation.start', now()->addMinutes(10), ['user' => $user->id]);
    }
}
