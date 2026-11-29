<?php

declare(strict_types=1);

namespace App\Livewire\Resumes;

use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\ShareLink;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** Private links to this CV's saved versions, one for each person they're sent to, with how often each was opened. */
final class ShareLinks extends Component
{
    #[Locked]
    public int $resumeId;

    public string $versionId = '';

    public string $label = '';

    public function mount(int $resumeId): void
    {
        $this->resumeId = $resumeId;
        $this->pickNewest();
    }

    /** A new version is the one to share next. */
    #[On('version-saved')]
    public function pickNewest(): void
    {
        $this->versionId = (string) $this->versions()->first()?->id;
    }

    public function create(): void
    {
        $this->label = trim($this->label);
        $this->validate([
            'versionId' => ['required', Rule::in($this->versions()->map(fn (ResumeVersion $version): string => (string) $version->id)->all())],
            'label' => ['required', 'string', 'max:100'],
        ], [], ['versionId' => __('Version'), 'label' => __('Who it is for')]);

        $version = $this->versions()->firstOrFail(fn (ResumeVersion $version): bool => (string) $version->id === $this->versionId);
        ShareLink::makeFor($version, $this->label);
        $this->label = '';
    }

    public function delete(int $id): void
    {
        $this->links()->firstWhere('id', $id)?->delete();
    }

    public function render(): View
    {
        return view('livewire.resumes.share-links', ['versions' => $this->versions(), 'links' => $this->links()]);
    }

    /** @return Collection<int, ResumeVersion> */
    private function versions(): Collection
    {
        return $this->resume()->versions()->get();
    }

    /** @return Collection<int, ShareLink> */
    private function links(): Collection
    {
        return ShareLink::query()
            ->whereHas('resumeVersion', fn (Builder $query) => $query->where('resume_id', $this->resume()->id))
            ->with('resumeVersion')
            ->latest('id')
            ->get();
    }

    private function resume(): Resume
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user->resumes()->findOrFail($this->resumeId);
    }
}
