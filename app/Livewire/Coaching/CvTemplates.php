<?php

declare(strict_types=1);

namespace App\Livewire\Coaching;

use App\Models\Resume;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceTemplate;
use App\Workspaces\Coaching;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * On a candidate's CV, while their coach works in the account: save the CV's look as one of
 * the workspace's templates, or give the CV a look saved from another candidate's.
 */
final class CvTemplates extends Component
{
    #[Locked]
    public int $resumeId;

    public string $name = '';

    public string $templateId = '';

    public function mount(int $resumeId): void
    {
        $this->resumeId = $resumeId;
        $this->resume();
    }

    public function save(): void
    {
        $this->name = trim($this->name);
        $this->validate(['name' => ['required', 'string', 'max:120']], attributes: ['name' => __('Name')]);
        $resume = $this->resume();

        $this->workspace()->templates()->create([
            'name' => $this->name,
            'template' => $resume->template,
            'settings' => $resume->look(),
            'created_by' => $this->coach()->id,
        ]);
        $this->reset('name');
    }

    /** Gives the CV the template's look; its content stays the candidate's. */
    public function apply(): void
    {
        $template = $this->workspace()->templates()->find($this->templateId);
        if (! $template instanceof WorkspaceTemplate || ! array_key_exists($template->template, Resume::TEMPLATES)) {
            $this->addError('templateId', __('Choose a template.'));

            return;
        }

        $resume = $this->resume();
        $resume->update(['template' => $template->template, 'settings' => $template->settings]);
        // Read through look() again, so anything unknown in the saved settings falls back to the default.
        $resume->update(['settings' => $resume->look()]);
        $this->redirectRoute('resumes.edit', ['id' => $resume->id]);
    }

    public function render(): View
    {
        return view('livewire.coaching.cv-templates', ['templates' => $this->workspace()->templates()->orderBy('name')->get()]);
    }

    /** The workspace of the coach working in this account; only they use this. */
    private function workspace(): Workspace
    {
        $workspace = Coaching::workspaceOf($this->coach());
        abort_if($workspace === null, 403);

        return $workspace;
    }

    private function coach(): User
    {
        $coach = Coaching::coach();
        abort_unless($coach instanceof User, 403);

        return $coach;
    }

    private function resume(): Resume
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user->resumes()->findOrFail($this->resumeId);
    }
}
