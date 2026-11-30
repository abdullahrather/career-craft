<?php

declare(strict_types=1);

namespace App\Livewire\Workspace;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceQuestion;
use App\Workspaces\Coaching;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * What the workspace's coaches share: the interview questions its candidates practise, and
 * the CV templates saved from candidates' CVs (saved and applied on a CV's page).
 */
final class Shared extends Component
{
    public string $question = '';

    public function addQuestion(): void
    {
        $workspace = $this->workspace();
        $this->question = trim($this->question);
        $this->validate(['question' => ['required', 'string', 'max:'.WorkspaceQuestion::MAX]], attributes: ['question' => __('Question')]);
        if ($workspace->questions()->count() >= WorkspaceQuestion::LIMIT) {
            $this->addError('question', __('The question bank holds at most :count questions. Remove one first.', ['count' => WorkspaceQuestion::LIMIT]));

            return;
        }

        $workspace->questions()->create(['question' => $this->question, 'created_by' => $this->user()->id]);
        $this->reset('question');
    }

    public function removeQuestion(int $id): void
    {
        $this->workspace()->questions()->whereKey($id)->delete();
    }

    public function removeTemplate(int $id): void
    {
        $this->workspace()->templates()->whereKey($id)->delete();
    }

    public function render(): View
    {
        $workspace = Coaching::workspaceOf($this->user());

        return view('livewire.workspace.shared', [
            'workspace' => $workspace,
            'questions' => $workspace?->questions()->oldest('id')->get(),
            'templates' => $workspace?->templates()->orderBy('name')->get(),
        ]);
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
