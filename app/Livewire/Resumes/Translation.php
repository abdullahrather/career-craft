<?php

declare(strict_types=1);

namespace App\Livewire\Resumes;

use App\Ai\AiRunner;
use App\Models\Resume;
use App\Models\ResumeTranslation;
use App\Models\TailoredChange;
use App\Models\User;
use App\Resumes\Translating;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Offers to translate a CV's content into the CV's language, and shows each suggested
 * translation to accept, edit or reject. A translation the fact guard flagged, or couldn't
 * check, is accepted only once the candidate confirms it. Polled while translations are
 * still being written, and refreshed when the CV's language changes in the editor.
 */
final class Translation extends Component
{
    #[Locked]
    public int $resumeId;

    public function mount(int $resumeId): void
    {
        $this->resumeId = $resumeId;
        $this->resume();
    }

    /** The editor saved the CV, perhaps in another language. */
    #[On('resume-saved')]
    public function refresh(): void {}

    public function translate(AiRunner $ai): void
    {
        $resume = $this->resume();
        if (($blocked = $ai->limitReached($resume->user)) !== null) {
            $this->addError('translation', $blocked);

            return;
        }
        Translating::start($resume);
    }

    public function confirm(int $id): void
    {
        $this->translation($id, TailoredChange::READY)->update(['confirmed' => true]);
    }

    public function accept(int $id): void
    {
        $translation = $this->translation($id, TailoredChange::READY);
        if ($translation->blocked()) {
            $this->addError('translation', __('Check the facts marked under this suggestion, and confirm them first.'));

            return;
        }
        $translation->update(['status' => TailoredChange::ACCEPTED]);
        $this->dispatch('resume-saved');
    }

    /**
     * Accepts the candidate's own wording instead of the suggestion, also for a text the AI
     * kept as it was. Their wording needs no check.
     */
    public function acceptEdited(int $id, string $text): void
    {
        $translation = $this->translation($id);
        abort_unless(in_array($translation->status, [TailoredChange::READY, TailoredChange::ACCEPTED, TailoredChange::UNCHANGED], true), 404);
        $text = trim($text);
        if ($text === '' || mb_strlen($text) > 5000) {
            $this->addError('translation', __('Write the translation, in at most 5,000 characters.'));

            return;
        }
        $translation->update(['suggestion' => $text, 'confirmed' => true, 'status' => TailoredChange::ACCEPTED]);
        $this->dispatch('resume-saved');
    }

    /** Accepts every suggestion that isn't waiting for a confirmation. */
    public function acceptAll(): void
    {
        $ready = $this->current()->where('status', TailoredChange::READY)->get();
        $open = $ready->reject(fn (ResumeTranslation $translation): bool => $translation->blocked());
        ResumeTranslation::query()->whereKey($open->modelKeys())->update(['status' => TailoredChange::ACCEPTED]);
        if ($open->count() < $ready->count()) {
            $this->addError('translation', __('Suggestions with facts to confirm were kept. Confirm or reject them one by one.'));
        }
        $this->dispatch('resume-saved');
    }

    /** Rejects a suggestion, or takes back an accepted one. */
    public function reject(int $id): void
    {
        $translation = $this->translation($id);
        abort_unless(in_array($translation->status, [TailoredChange::READY, TailoredChange::ACCEPTED], true), 404);
        $translation->update(['status' => TailoredChange::REJECTED]);
        $this->dispatch('resume-saved');
    }

    public function render(): View
    {
        $resume = $this->resume();

        return view('livewire.resumes.translation', [
            'resume' => $resume,
            'translations' => $this->current()->get(),
            'pending' => count(Translating::pending($resume)),
        ]);
    }

    /** One of the signed-in person's CVs; anyone else's simply isn't found. */
    private function resume(): Resume
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user->resumes()->findOrFail($this->resumeId);
    }

    /** @return HasMany<ResumeTranslation, Resume> The translations into the CV's current language. */
    private function current(): HasMany
    {
        $resume = $this->resume();

        return $resume->translations()->where('language', $resume->language);
    }

    private function translation(int $id, ?string $status = null): ResumeTranslation
    {
        $translation = $this->current()->findOrFail($id);
        abort_unless($status === null || $translation->status === $status, 404);

        return $translation;
    }
}
