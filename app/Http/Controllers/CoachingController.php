<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Workspaces\Coaching;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * A workspace member opening one of its candidates' accounts to work in it, and going back.
 * Both steps go into the audit log, and only the workspace's own candidates can be opened.
 */
final class CoachingController
{
    public function open(Request $request, User $candidate): RedirectResponse
    {
        $member = $request->user();
        abort_unless($member instanceof User, 403);
        abort_if(Coaching::active() || $request->session()->has(ImpersonationController::SESSION_KEY), 403);
        $workspace = Coaching::workspaceOf($member);
        abort_unless($workspace !== null && $workspace->candidates()->whereKey($candidate->id)->exists(), 403);
        // A team account would bring the admin panel with it; such accounts can't become candidates, and aren't opened.
        abort_if($candidate->isStaff(), 403);

        AuditLog::record(AuditLog::COACHING_STARTED, $candidate, ['workspace' => $workspace->name], $member);
        Coaching::switchTo($request, $candidate);
        $request->session()->put(Coaching::SESSION_KEY, $member->id);

        return to_route('dashboard');
    }

    public function back(Request $request): RedirectResponse
    {
        $member = User::query()->find($request->session()->pull(Coaching::SESSION_KEY));
        $candidate = $request->user();
        abort_unless($member instanceof User && $candidate instanceof User, 403);

        AuditLog::record(AuditLog::COACHING_STOPPED, $candidate, actor: $member);
        Coaching::switchTo($request, $member);

        return to_route('workspace');
    }
}
