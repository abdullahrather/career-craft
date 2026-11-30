<?php

declare(strict_types=1);

namespace App\Workspaces;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A workspace member working in one of its candidates' accounts. The session holds the
 * member's own account meanwhile, and the candidate's account settings stay out of reach.
 */
final class Coaching
{
    /** The session key that holds the member's own account while they work in a candidate's. */
    public const string SESSION_KEY = 'coach_id';

    public static function active(): bool
    {
        return session()->has(self::SESSION_KEY);
    }

    /** The workspace $member runs, if any. */
    public static function workspaceOf(User $member): ?Workspace
    {
        return Workspace::query()->whereHas('members', fn ($query) => $query->whereKey($member->id))->first();
    }

    /**
     * Signs in as another account in this session. A password confirmed a moment ago, and
     * the stored password hash, belong to the account signed in before, so they go.
     */
    public static function switchTo(Request $request, User $user): void
    {
        $request->session()->forget(['auth.password_confirmed_at', 'password_hash_web']);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
    }
}
