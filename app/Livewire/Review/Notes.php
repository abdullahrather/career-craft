<?php

declare(strict_types=1);

namespace App\Livewire\Review;

use App\Models\CoverLetter;
use App\Models\Resume;
use App\Models\ReviewNote;
use App\Models\User;
use App\Workspaces\Coaching;
use App\Workspaces\Reviewing;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Coaching notes on a CV or cover letter. A coach working in the candidate's account writes
 * comments and suggests new wording for a text; the candidate, in their own account, marks
 * comments done and accepts or rejects suggestions.
 */
final class Notes extends Component
{
    #[Locked]
    public string $type;

    #[Locked]
    public int $documentId;

    /** The text a note is about, by its key from Reviewing::texts(), or '' for the whole document. */
    public string $target = '';

    public string $kind = ReviewNote::COMMENT;

    /** The note, or the new wording. Not "body": the letter editor on the same page has a field of that name. */
    public string $wording = '';

    /** The wording last put in the box from a chosen text, so switching texts replaces it unless the coach changed it. */
    public string $prefilled = '';

    public function mount(string $type, int $documentId): void
    {
        abort_unless(in_array($type, ['resume', 'letter'], true), 404);
        $this->type = $type;
        $this->documentId = $documentId;
        $this->document();
    }

    /** Choosing a text to reword starts the suggestion from its current wording, unless the coach already wrote their own. */
    public function updatedTarget(): void
    {
        $text = $this->text();
        $untouched = trim($this->wording) === '' || $this->wording === $this->prefilled;
        if ($this->kind === ReviewNote::SUGGESTION && $text !== null && $untouched) {
            $this->wording = $this->prefilled = $text['text'];
        }
    }

    public function updatedKind(): void
    {
        $this->updatedTarget();
    }

    public function add(): void
    {
        $coach = $this->coach();
        $this->wording = trim($this->wording);
        $this->validate([
            'kind' => ['required', Rule::in([ReviewNote::COMMENT, ReviewNote::SUGGESTION])],
            'wording' => ['required', 'string', 'max:'.ReviewNote::BODY_MAX],
        ], attributes: ['wording' => __('Note')]);

        $text = $this->text();
        if ($this->target !== '' && $text === null) {
            $this->addError('target', __('That text changed meanwhile. Choose it again.'));

            return;
        }
        if ($this->kind === ReviewNote::SUGGESTION && ($text === null || $text['text'] === $this->wording)) {
            $this->addError('wording', $text === null ? __('Choose the text to reword.') : __('Change the wording to suggest something new.'));

            return;
        }

        $this->document()->reviewNotes()->create([
            'user_id' => $this->user()->id,
            'author_id' => $coach->id,
            'kind' => $this->kind,
            'target_type' => $text !== null ? $text['target']::class : null,
            'target_id' => $text !== null ? $text['target']->getKey() : null,
            'field' => $text['field'] ?? null,
            'label' => $text !== null ? mb_substr($text['label'], 0, 300) : null,
            'original' => $text['text'] ?? null,
            'body' => $this->wording,
            'status' => ReviewNote::OPEN,
        ]);
        $this->reset('target', 'wording', 'prefilled');
    }

    /** A coach takes back one of their notes the candidate hasn't answered yet. */
    public function remove(int $id): void
    {
        $this->document()->reviewNotes()->where('status', ReviewNote::OPEN)->where('author_id', $this->coach()->id)->whereKey($id)->delete();
    }

    public function accept(int $id): void
    {
        $note = $this->answerable($id, ReviewNote::SUGGESTION);
        if (! Reviewing::apply($note)) {
            $this->addError('notes', __('The text has changed since this was suggested, so it can\'t be applied. Reject it, or change the text yourself.'));

            return;
        }
        $note->update(['status' => ReviewNote::ACCEPTED]);
        $this->dispatch('resume-saved');
    }

    public function reject(int $id): void
    {
        $this->answerable($id, ReviewNote::SUGGESTION)->update(['status' => ReviewNote::REJECTED]);
    }

    public function done(int $id): void
    {
        $this->answerable($id, ReviewNote::COMMENT)->update(['status' => ReviewNote::DONE]);
    }

    public function render(): View
    {
        $notes = $this->document()->reviewNotes()->with('author')->oldest('id')->get();

        return view('livewire.review.notes', [
            'coaching' => Coaching::active(),
            'open' => $notes->where('status', ReviewNote::OPEN),
            'answered' => $notes->where('status', '!=', ReviewNote::OPEN)->count(),
            'texts' => Coaching::active() ? Reviewing::texts($this->document()) : [],
        ]);
    }

    /**
     * The chosen text, as the document shows it now.
     *
     * @return array{key: string, label: string, text: string, target: Model, field: string}|null
     */
    private function text(): ?array
    {
        foreach (Reviewing::texts($this->document()) as $text) {
            if ($text['key'] === $this->target) {
                return $text;
            }
        }

        return null;
    }

    /** An open note the candidate answers in their own account, never their coach. */
    private function answerable(int $id, string $kind): ReviewNote
    {
        abort_if(Coaching::active(), 403);

        return $this->document()->reviewNotes()->where('status', ReviewNote::OPEN)->where('kind', $kind)->findOrFail($id);
    }

    /** The coach working in this account; only they write notes. */
    private function coach(): User
    {
        $coach = Coaching::coach();
        abort_unless($coach instanceof User, 403);

        return $coach;
    }

    private function document(): Resume|CoverLetter
    {
        $user = $this->user();

        return $this->type === 'resume' ? $user->resumes()->findOrFail($this->documentId) : $user->coverLetters()->findOrFail($this->documentId);
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
