<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Billing\Plans;
use App\Filament\Resources\Users\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/** Changes a person's plan or admin rights; each change goes into the audit log. */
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

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        abort_unless($record instanceof User, 404);
        $plan = is_string($data['plan'] ?? null) && in_array($data['plan'], Plans::NAMES, true) ? $data['plan'] : $record->plan;
        // Kept as it was for the admin's own account, whatever the form sends.
        $admin = $record->is(auth()->user()) ? $record->is_admin : (bool) ($data['is_admin'] ?? $record->is_admin);

        if ($plan !== $record->plan) {
            AuditLog::record(AuditLog::PLAN_CHANGED, $record, ['from' => $record->plan, 'to' => $plan]);
        }
        if ($admin !== $record->is_admin) {
            AuditLog::record($admin ? AuditLog::ADMIN_GRANTED : AuditLog::ADMIN_REMOVED, $record);
        }
        // Neither is fillable: they aren't for people to set themselves.
        $record->forceFill(['plan' => $plan, 'is_admin' => $admin])->save();

        return $record;
    }

    private function user(): User
    {
        $record = $this->getRecord();
        abort_unless($record instanceof User, 404);

        return $record;
    }
}
