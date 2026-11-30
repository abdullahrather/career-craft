<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Admin\Access;
use App\Filament\Resources\Users\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * An admin signing in as someone to see what they see and help them, and back. The link
 * comes signed from the admin panel, the admin confirms their password first, and both
 * steps go into the audit log. No one on the team can be signed in as.
 */
final class ImpersonationController
{
    /** The session key that holds the admin's own account while they are signed in as someone. */
    public const string SESSION_KEY = 'impersonator_id';

    public function start(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin instanceof User && $admin->can(Access::IMPERSONATE), 403);
        abort_unless(UserResource::canImpersonate($user), 403);
        abort_if($request->session()->has(self::SESSION_KEY), 403);

        AuditLog::record(AuditLog::IMPERSONATION_STARTED, $user, actor: $admin);
        $this->switchTo($request, $user);
        $request->session()->put(self::SESSION_KEY, $admin->id);

        return to_route('dashboard');
    }

    public function stop(Request $request): RedirectResponse
    {
        $admin = User::query()->find($request->session()->pull(self::SESSION_KEY));
        $user = $request->user();
        // Back to the account the session came from, even if its role was taken away meanwhile.
        abort_unless($admin instanceof User && $user instanceof User, 403);

        AuditLog::record(AuditLog::IMPERSONATION_STOPPED, $user, actor: $admin);
        $this->switchTo($request, $admin);

        return redirect(UserResource::getUrl('index'));
    }

    /**
     * Signs in as another account in this session. A password confirmed a moment ago, and
     * the stored password hash, belong to the account signed in before, so they go.
     */
    private function switchTo(Request $request, User $user): void
    {
        $request->session()->forget(['auth.password_confirmed_at', 'password_hash_web']);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
    }
}
