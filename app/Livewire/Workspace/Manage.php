<?php

declare(strict_types=1);

namespace App\Livewire\Workspace;

use App\Models\User;
use App\Models\Workspace;
use App\Workspaces\Coaching;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Starting a workspace, then its candidates: each with how far they are, a way to open their
 * account, and adding more.
 */
final class Manage extends Component
{
    public string $workspaceName = '';

    public string $name = '';

    public string $email = '';

    public function start(): void
    {
        // Not for the account a coach is working in: Livewire's own requests pass the page's middleware.
        abort_if(Coaching::active() || Coaching::workspaceOf($this->user()) !== null, 403);
        $this->workspaceName = trim($this->workspaceName);
        $this->validate(['workspaceName' => ['required', 'string', 'max:100']], attributes: ['workspaceName' => __('Workspace name')]);

        Workspace::start($this->user(), $this->workspaceName);
        $this->reset('workspaceName');
    }

    public function add(): void
    {
        $workspace = Coaching::workspaceOf($this->user());
        abort_if($workspace === null || Coaching::active(), 403);
        $this->name = trim($this->name);
        $this->email = mb_strtolower(trim($this->email));
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        ], ['email.unique' => __('This address already has a CareerCraft account.')], ['name' => __('Name'), 'email' => __('Email')]);

        $workspace->addCandidate($this->name, $this->email, app()->getLocale());
        $this->reset('name', 'email');
    }

    public function render(): View
    {
        $workspace = Coaching::workspaceOf($this->user());
        $candidates = $workspace?->candidates()
            ->with('profile')
            ->withCount(['resumes', 'applications'])
            ->orderBy('name')
            ->get();

        return view('livewire.workspace.manage', ['workspace' => $workspace, 'candidates' => $candidates]);
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
