<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Billing\Plans;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** What an admin can change about a person: their plan and admin rights. Name and email are theirs to change. */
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
                        Toggle::make('is_admin')
                            ->label(__('Admin'))
                            ->helperText(__('Admins open this panel and change the platform\'s settings. You can\'t take your own admin rights away.'))
                            ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false),
                    ])
                    ->columns(2),
            ]);
    }
}
