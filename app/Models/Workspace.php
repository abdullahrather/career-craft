<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * A career coach's, agency's or career service's workspace: the people who run it and the
 * candidates it looks after. A member opens a candidate's account to work in it.
 *
 * @property int $id
 * @property string $name
 */
#[Fillable(['name'])]
final class Workspace extends Model
{
    public const string OWNER = 'owner';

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
}
