<?php

declare(strict_types=1);

namespace App\Models;

use App\Notifications\WorkspaceInvited;
use App\Workspaces\Coaching;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * A career coach's, agency's or career service's workspace: the coaches who run it, up to
 * its seats, and the candidates it looks after. A coach opens a candidate's account to work
 * in it. People with an account join only by accepting an invitation.
 *
 * @property int $id
 * @property string $name
 * @property int $seats
 * @property string|null $logo_path
 */
#[Fillable(['name', 'seats'])]
final class Workspace extends Model
{
    public const string OWNER = 'owner';

    public const string COACH = 'coach';

    public const string CANDIDATE = 'candidate';

    /** Starts a workspace run by $owner. */
    public static function start(User $owner, string $name): self
    {
        return DB::transaction(function () use ($owner, $name): self {
            $workspace = self::query()->create(['name' => $name]);
            $workspace->members()->attach($owner->id, ['role' => self::OWNER, 'created_at' => now()]);

            return $workspace;
        });
    }

    /**
     * Adds a candidate with a new account, which the workspace looks after. It has no password
     * anyone knows and an unconfirmed address, so it gets no emails; the person can take it
     * over later with "Forgot your password?".
     */
    public function addCandidate(string $name, string $email, string $locale): User
    {
        return DB::transaction(function () use ($name, $email, $locale): User {
            $candidate = User::query()->create(['name' => $name, 'email' => $email, 'password' => Hash::make(Str::random(40)), 'locale' => $locale]);
            $this->candidates()->attach($candidate->id, ['created_at' => now()]);

            return $candidate;
        });
    }

    /** Coach seats in use: the coaches, and colleagues invited who haven't answered yet. */
    public function seatsTaken(): int
    {
        return $this->members()->count() + $this->invitations()->where('role', self::COACH)->where('expires_at', '>', now())->count();
    }

    /**
     * Sends an invitation by email, replacing any earlier one to the same address. The link
     * holds a random token, of which only a hash is kept.
     */
    public function invite(User $by, string $email, string $role): WorkspaceInvitation
    {
        $token = Str::random(40);
        $invitation = DB::transaction(function () use ($by, $email, $role, $token): WorkspaceInvitation {
            $this->invitations()->where('email', $email)->delete();

            return $this->invitations()->create([
                'email' => $email,
                'role' => $role,
                'token_hash' => hash('sha256', $token),
                'invited_by' => $by->id,
                'expires_at' => now()->addDays(WorkspaceInvitation::DAYS),
            ]);
        });

        $account = User::query()->where('email', $email)->first();
        Notification::route('mail', $email)->notify((new WorkspaceInvited($this->name, $by->name, $role, $token))->locale($account->locale ?? app()->getLocale()));

        return $invitation;
    }

    /**
     * Why $user can't take up $invitation, or null when they can: it must be their address, a
     * person belongs to one workspace, and the team's accounts can't be opened by coaches.
     */
    public static function refusal(WorkspaceInvitation $invitation, User $user): ?string
    {
        $inWorkspace = DB::table('workspace_members')->where('user_id', $user->id)->exists() || DB::table('workspace_candidates')->where('user_id', $user->id)->exists();

        if (mb_strtolower($user->email) !== $invitation->email) {
            return __('This invitation is for :email. Sign in with that account to answer it.', ['email' => $invitation->email]);
        }
        if ($inWorkspace) {
            return __('Your account already belongs to a workspace. Leave it first, under Settings.');
        }
        if ($invitation->role === self::CANDIDATE && $user->isStaff()) {
            return __('Accounts on the CareerCraft team can\'t be candidates in a workspace.');
        }

        return null;
    }

    /** $user takes up $invitation: as a coach, or as a candidate whose account the coaches may open. */
    public static function accept(WorkspaceInvitation $invitation, User $user): void
    {
        abort_if(self::refusal($invitation, $user) !== null, 403);
        DB::transaction(function () use ($invitation, $user): void {
            $relation = $invitation->role === self::COACH ? $invitation->workspace->members() : $invitation->workspace->candidates();
            $relation->attach($user->id, array_filter(['role' => $invitation->role === self::COACH ? self::COACH : null, 'created_at' => now()]));
            $invitation->delete();
        });
    }

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_members')->withPivot('role');
    }

    /** @return BelongsToMany<User, $this> */
    public function candidates(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_candidates');
    }

    /** @return HasMany<WorkspaceTemplate, $this> */
    public function templates(): HasMany
    {
        return $this->hasMany(WorkspaceTemplate::class);
    }

    /** @return HasMany<WorkspaceQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(WorkspaceQuestion::class);
    }

    /** The workspace whose logo $user sees instead of CareerCraft's: the one they coach in or the one that looks after them, if it has a logo. */
    public static function brandFor(User $user): ?self
    {
        $workspace = Coaching::workspaceOf($user) ?? self::lookingAfter($user);

        return $workspace?->logo_path !== null ? $workspace : null;
    }

    /** The workspace that looks after $candidate, if one does. */
    public static function lookingAfter(User $candidate): ?self
    {
        return self::query()->whereHas('candidates', fn ($query) => $query->whereKey($candidate->id))->first();
    }

    /** @return HasMany<WorkspaceInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(WorkspaceInvitation::class);
    }
}
