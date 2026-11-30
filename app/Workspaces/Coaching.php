<?php

declare(strict_types=1);

namespace App\Workspaces;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * A workspace member working in one of its candidates' accounts. The session holds the
 * member's own account meanwhile, and the candidate's account settings stay out of reach.
 */
final class Coaching
{
    /** The session key that holds the member's own account while they work in a candidate's. */
    public const string SESSION_KEY = 'coach_id';

    /** The Livewire components of an account's own settings and of a workspace, which a coach in a candidate's account can't use. */
    private const array ACCOUNT_COMPONENTS = ['App\\Livewire\\Settings\\', 'App\\Livewire\\Workspace\\'];

    /**
     * Refuses an account's own components while a coach works in it. Livewire's requests all go
     * to one address, which the path check in KeepAccountSettingsFromCoaches can't tell apart,
     * and a component loaded on the coach's own page could otherwise be sent again from here.
     */
    public static function guard(Component $component): void
    {
        abort_if(self::active() && Str::startsWith($component::class, self::ACCOUNT_COMPONENTS), 403);
    }

    public static function active(): bool
    {
        return session()->has(self::SESSION_KEY);
    }

    /** The coach working in this account, if one is. */
    public static function coach(): ?User
    {
        $id = session(self::SESSION_KEY);

        return is_int($id) ? User::query()->find($id) : null;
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
