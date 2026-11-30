<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Models\User;
use App\Models\Workspace;
use App\Workspaces\Coaching;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The account's place in a workspace: for a candidate, who looks after it and a way to leave;
 * for a coach, their workspace; for anyone else, how to start one.
 */
final class WorkspaceMembership extends Component
{
    /** A candidate takes their account out of the workspace, whose coaches can't open it any more. */
    public function leave(): void
    {
        $this->candidateOf()?->candidates()->detach($this->user()->id);
    }

    public function render(): View
    {
        $looksAfter = $this->candidateOf();

        return view('livewire.settings.workspace-membership', [
            'looksAfter' => $looksAfter,
            'coaches' => $looksAfter?->members()->orderBy('name')->pluck('name')->all() ?? [],
            'runs' => Coaching::workspaceOf($this->user()),
        ]);
    }

    private function candidateOf(): ?Workspace
    {
        return Workspace::query()->whereHas('candidates', fn ($query) => $query->whereKey($this->user()->id))->first();
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
