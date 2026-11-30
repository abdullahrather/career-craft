<?php

declare(strict_types=1);

namespace App\Livewire\Workspace;

use App\Models\User;
use App\Models\Workspace;
use App\Workspaces\Coaching;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Starting a workspace, then running it: its candidates (added, invited, opened, removed),
 * its coaches up to the seats (invited and removed by the owner), and the invitations still
 * waiting for an answer.
 */
final class Manage extends Component
{
    /** Invitations a coach may send in an hour: each is an email to an address they typed. */
    public const int INVITES_PER_HOUR = 10;

    public string $workspaceName = '';

    public string $name = '';

    public string $email = '';

    public string $coachEmail = '';

    /** What the last action did, when the list alone doesn't show it. */
    public ?string $notice = null;

    public function start(): void
    {
        abort_if(Coaching::workspaceOf($this->user()) !== null, 403);
        $this->workspaceName = trim($this->workspaceName);
        $this->validate(['workspaceName' => ['required', 'string', 'max:100']], attributes: ['workspaceName' => __('Workspace name')]);

        Workspace::start($this->user(), $this->workspaceName);
        $this->reset('workspaceName');
    }

    /** A new account the workspace looks after, or, for an address that has one, an invitation to accept. */
    public function add(): void
    {
        $workspace = $this->workspace();
        $this->name = trim($this->name);
        $this->email = mb_strtolower(trim($this->email));
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ], attributes: ['name' => __('Name'), 'email' => __('Email')]);

        $account = User::query()->where('email', $this->email)->first();
        if ($account === null) {
            $workspace->addCandidate($this->name, $this->email, app()->getLocale());
            $this->notice = null;
        } else {
            if ($workspace->candidates()->whereKey($account->id)->exists() || $workspace->members()->whereKey($account->id)->exists()) {
                $this->addError('email', __('This person is already in the workspace.'));

                return;
            }
            if (! $this->mayInvite('email')) {
                return;
            }
            $workspace->invite($this->user(), $this->email, Workspace::CANDIDATE);
            $this->notice = __(':email already has an account, so they got an invitation. They join once they accept it.', ['email' => $this->email]);
        }
        $this->reset('name', 'email');
    }

    public function inviteCoach(): void
    {
        $workspace = $this->workspace();
        abort_unless($this->isOwner($workspace), 403);
        $this->coachEmail = mb_strtolower(trim($this->coachEmail));
        $this->validate(['coachEmail' => ['required', 'string', 'email', 'max:255']], attributes: ['coachEmail' => __('Email')]);

        if ($workspace->members()->where('email', $this->coachEmail)->exists()) {
            $this->addError('coachEmail', __('This person is already a coach here.'));

            return;
        }
        if ($workspace->seatsTaken() >= $workspace->seats) {
            $this->addError('coachEmail', __('All :count seats are taken. Remove a coach or withdraw an invitation first.', ['count' => $workspace->seats]));

            return;
        }
        if (! $this->mayInvite('coachEmail')) {
            return;
        }
        $workspace->invite($this->user(), $this->coachEmail, Workspace::COACH);
        $this->notice = __('Invitation sent to :email.', ['email' => $this->coachEmail]);
        $this->reset('coachEmail');
    }

    public function withdraw(int $id): void
    {
        $this->workspace()->invitations()->whereKey($id)->delete();
    }

    /** Takes a candidate out of the workspace. Their account stays, and its coaches can't open it any more. */
    public function removeCandidate(int $id): void
    {
        $this->workspace()->candidates()->detach($id);
    }

    public function removeCoach(int $id): void
    {
        $workspace = $this->workspace();
        abort_unless($this->isOwner($workspace), 403);
        $workspace->members()->wherePivot('role', Workspace::COACH)->detach($id);
    }

    /** A coach leaves the workspace; the owner stays with it. */
    public function leave(): void
    {
        $workspace = $this->workspace();
        abort_if($this->isOwner($workspace), 403);
        $workspace->members()->detach($this->user()->id);
        $this->redirectRoute('dashboard', navigate: true);
    }

    public function render(): View
    {
        $workspace = Coaching::workspaceOf($this->user());

        return view('livewire.workspace.manage', [
            'workspace' => $workspace,
            'owner' => $workspace !== null && $this->isOwner($workspace),
            'candidates' => $workspace?->candidates()->with('profile')->withCount(['resumes', 'applications'])->orderBy('name')->get(),
            'coaches' => $workspace?->members()->orderBy('name')->get(),
            'invitations' => $workspace?->invitations()->where('expires_at', '>', now())->oldest('id')->get(),
            'seatsTaken' => $workspace?->seatsTaken(),
        ]);
    }

    private function mayInvite(string $field): bool
    {
        $key = "workspace-invites:{$this->user()->id}";
        if (RateLimiter::tooManyAttempts($key, self::INVITES_PER_HOUR)) {
            $this->addError($field, __('You sent many messages in a short time. Try again in :minutes minutes.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]));

            return false;
        }
        RateLimiter::hit($key, 3600);

        return true;
    }

    private function isOwner(Workspace $workspace): bool
    {
        return $workspace->members()->whereKey($this->user()->id)->wherePivot('role', Workspace::OWNER)->exists();
    }

    private function workspace(): Workspace
    {
        $workspace = Coaching::workspaceOf($this->user());
        abort_if($workspace === null, 403);

        return $workspace;
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
