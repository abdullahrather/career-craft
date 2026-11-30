<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Admin\Access;
use App\Billing\Plans;
use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

/** What the team can change about a person: their plan and roles. Name and email are theirs to change. */
final class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Account'))
                    ->schema([
                        TextInput::make('name')->label(__('Name'))->disabled()->dehydrated(false),
                        TextInput::make('email')->label(__('Email'))->disabled()->dehydrated(false),
                        Select::make('plan')
                            ->label(__('Plan'))
                            ->options(Plans::names())
                            ->required()
                            ->selectablePlaceholder(false)
                            ->helperText(__('A Pro subscription paid through Stripe comes on top of this.')),
                        CheckboxList::make('roles')
                            ->label(__('Roles'))
                            ->options(fn (): array => collect(Access::names(Role::query()->orderBy('id')->pluck('name')))->mapWithKeys(fn (string $name): array => [$name => Access::roleLabel($name)])->all())
                            // No one hands on more than they may do themselves (Access::canGrant), so no one can raise their own rights through someone else.
                            ->disableOptionWhen(function (string $value): bool {
                                $role = Role::query()->with('permissions')->where('name', $value)->first();

                                return ! $role instanceof Role || ! Access::canGrant(auth()->user() instanceof User ? auth()->user() : null, $role);
                            })
                            ->helperText(__('A role opens this panel; each one allows what is set under Roles. You can\'t change your own roles.'))
                            ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false),
                    ])
                    ->columns(2),
            ]);
    }
}
