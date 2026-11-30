<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Admin\Access;
use App\Billing\Plans;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

/** The list of people: who they are, their plan, how much AI they used this month and when they signed up. */
final class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Subscriptions for the plan (Plans::of), and this month's AI requests, in one query each.
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['subscriptions', 'roles'])
                ->withCount(['aiUsages as ai_credits' => fn (Builder $usage) => $usage->where('created_at', '>=', now()->startOfMonth())]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable(),
                TextColumn::make('email')->label(__('Email'))->searchable()->sortable(),
                TextColumn::make('plan')->label(__('Plan'))
                    ->state(fn (User $record): string => Plans::names()[Plans::of($record)] ?? Plans::of($record))
                    ->badge(),
                TextColumn::make('roles')->label(__('Roles'))
                    ->state(fn (User $record): array => array_map(Access::roleLabel(...), Access::names($record->roles->pluck('name'))))
                    ->badge(),
                TextColumn::make('ai_credits')->label(__('AI credits this month'))->numeric()->sortable(),
                TextColumn::make('created_at')->label(__('Signed up'))->date()->sortable(),
            ])
            ->filters([
                // The same rule as the Plan column, so a Stripe subscriber is found under Pro.
                SelectFilter::make('plan')->label(__('Plan'))->options(Plans::names())
                    ->query(fn (Builder $query, array $data): Builder => is_string($data['value'] ?? null) && $data['value'] !== '' ? Plans::whereOn($query, $data['value']) : $query),
                SelectFilter::make('roles')->label(__('Role'))->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Role $role): string => Access::roleLabel($role->name)),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('impersonate')
                    ->label(__('Sign in as'))
                    ->icon(Heroicon::OutlinedArrowRightEndOnRectangle)
                    ->url(fn (User $record): string => UserResource::impersonationUrl($record))
                    ->visible(fn (User $record): bool => UserResource::canImpersonate($record)),
            ]);
    }
}
