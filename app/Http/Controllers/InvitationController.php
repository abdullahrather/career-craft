<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Answering an invitation to a workspace, signed in with the address it was sent to. */
final class InvitationController
{
    public function show(Request $request, string $token): View
    {
        $invitation = WorkspaceInvitation::findByToken($token);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return view('invitation', [
            'invitation' => $invitation,
            'token' => $token,
            'refusal' => $invitation !== null ? Workspace::refusal($invitation, $user) : null,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $invitation = WorkspaceInvitation::findByToken($token);
        abort_if($invitation === null, 404);

        Workspace::accept($invitation, $user);

        // A coach goes to the workspace; a candidate to Settings, which says who looks after their account.
        return $invitation->role === Workspace::COACH ? to_route('workspace') : redirect(route('settings').'#workspace-settings');
    }

    public function decline(Request $request, string $token): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $invitation = WorkspaceInvitation::findByToken($token);
        abort_if($invitation === null || mb_strtolower($user->email) !== $invitation->email, 404);

        $invitation->delete();

        return to_route('dashboard');
    }
}
