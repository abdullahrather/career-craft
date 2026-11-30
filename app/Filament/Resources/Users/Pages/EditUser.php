<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Admin\Access;
use App\Billing\Plans;
use App\Filament\Resources\Users\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

/** Changes a person's plan or roles; each change goes into the audit log. */
final class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('impersonate')
                ->label(__('Sign in as'))
                ->icon(Heroicon::OutlinedArrowRightEndOnRectangle)
                ->url(fn (): string => UserResource::impersonationUrl($this->user()))
                ->visible(fn (): bool => UserResource::canImpersonate($this->user())),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, 'roles' => $this->user()->getRoleNames()->all()];
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        abort_unless($record instanceof User, 404);
        $plan = is_string($data['plan'] ?? null) && in_array($data['plan'], Plans::NAMES, true) ? $data['plan'] : $record->plan;
        $before = Access::names($record->getRoleNames());
        sort($before);
        $roles = $this->roles($record, $data['roles'] ?? $before, $before);

        if ($plan !== $record->plan) {
            AuditLog::record(AuditLog::PLAN_CHANGED, $record, ['from' => $record->plan, 'to' => $plan]);
            // Not fillable: people don't set their own plan.
            $record->forceFill(['plan' => $plan])->save();
        }
        if ($roles !== $before) {
            AuditLog::record(AuditLog::ROLES_CHANGED, $record, ['from' => $before, 'to' => $roles]);
            $record->syncRoles($roles);
        }

        return $record;
    }

    /**
     * The roles to give: existing ones only, none changed on one's own account, and Admin
     * kept as it was unless an admin changes it.
     *
     * @param  list<string>  $before
     * @return list<string>
     */
    private function roles(User $record, mixed $wanted, array $before): array
    {
        if ($record->is(auth()->user()) || ! is_array($wanted)) {
            return $before;
        }
        $roles = Access::names(Role::query()->whereIn('name', Access::names($wanted))->pluck('name'));
        if (! (auth()->user()?->hasRole(Access::ADMIN) ?? false)) {
            $roles = array_diff($roles, [Access::ADMIN]);
            if (in_array(Access::ADMIN, $before, true)) {
                $roles[] = Access::ADMIN;
            }
        }
        sort($roles);

        return array_values(array_unique($roles));
    }

    private function user(): User
    {
        $record = $this->getRecord();
        abort_unless($record instanceof User, 404);

        return $record;
    }
}
