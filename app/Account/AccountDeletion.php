<?php

declare(strict_types=1);

namespace App\Account;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Cashier\Cashier;
use Stripe\Exception\InvalidRequestException;

/**
 * Deletes an account and everything that belongs to it. The database removes the rows that
 * hang off the account (ON DELETE CASCADE); this removes what it can't: the stored files,
 * the customer at Stripe, signed-in sessions, API tokens and roles. A workspace the person
 * runs passes to another coach, or is deleted when nobody else coaches in it. Rows that stay for others (a coach's notes on someone else's CV, AI use counts,
 * audit entries) lose the link to the account instead.
 */
final class AccountDeletion
{
    /**
     * Stripe is asked first: if it can't be reached, the exception stops the deletion before
     * anything is removed, so no subscription keeps charging an account that's gone.
     */
    public static function delete(User $user): void
    {
        $disk = Storage::disk('local');
        // A workspace has one owner. Its longest-serving other coach takes it over; with no
        // other coach it goes with the account (its candidates keep their own accounts).
        $owned = Workspace::query()
            ->whereHas('members', fn ($query) => $query->whereKey($user->id)->where('workspace_members.role', Workspace::OWNER))
            ->get();
        $successors = [];
        $alone = [];
        foreach ($owned as $workspace) {
            $next = $workspace->members()->whereKeyNot($user->id)->orderBy('workspace_members.created_at')->orderBy('users.id')->first();
            if ($next instanceof User) {
                $successors[] = [$workspace, $next];
            } else {
                $alone[] = $workspace;
            }
        }

        $files = array_values(array_filter([$user->profile?->photo_path, ...array_map(fn (Workspace $workspace): ?string => $workspace->logo_path, $alone)], is_string(...)));
        $directories = [
            ...array_map(ResumeVersion::directory(...), array_filter($user->resumes()->pluck('id')->all(), is_int(...))),
            ...array_map(Application::directory(...), array_filter($user->applications()->pluck('id')->all(), is_int(...))),
        ];

        if ($user->hasStripeId() && filled(config('cashier.secret'))) {
            // Deleting the customer also ends any subscription at once. A customer that's
            // already gone at Stripe is what deleting would achieve, so it doesn't stop this.
            try {
                Cashier::stripe()->customers->delete((string) $user->stripe_id);
            } catch (InvalidRequestException $exception) {
                if ($exception->getStripeCode() !== 'resource_missing') {
                    throw $exception;
                }
            }
        }

        DB::transaction(function () use ($user, $successors, $alone): void {
            foreach ($successors as [$workspace, $next]) {
                $workspace->members()->updateExistingPivot($next->id, ['role' => Workspace::OWNER]);
            }
            foreach ($alone as $workspace) {
                $workspace->delete();
            }
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->tokens()->delete();
            $user->syncRoles([]);
            $user->syncPermissions([]);
            $subscriptions = DB::table('subscriptions')->where('user_id', $user->id)->pluck('id');
            DB::table('subscription_items')->whereIn('subscription_id', $subscriptions)->delete();
            DB::table('subscriptions')->whereIn('id', $subscriptions)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            AuditLog::record('account.deleted', $user, actor: $user);
            $user->delete();
        });

        $disk->delete($files);
        foreach ($directories as $directory) {
            $disk->deleteDirectory($directory);
        }
    }
}
