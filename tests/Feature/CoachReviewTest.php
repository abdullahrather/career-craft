<?php

declare(strict_types=1);

use App\Livewire\Review\Notes;
use App\Models\CoverLetter;
use App\Models\Experience;
use App\Models\Resume;
use App\Models\ReviewNote;
use App\Models\User;
use App\Models\Workspace;
use App\Resumes\ResumeDocument;
use App\Workspaces\Coaching;
use App\Workspaces\Reviewing;
use Livewire\Livewire;

/**
 * A coach and one candidate with a profile, a job with two bullet points, and a CV.
 *
 * @return array{User, User, Experience, Resume}
 */
function reviewSetup(): array
{
    $coach = User::factory()->create(['name' => 'Nora Coach']);
    $workspace = Workspace::start($coach, 'Kompass Karriereberatung');
    $lena = $workspace->addCandidate('Lena Fischer', 'lena.fischer@example.com', 'en');
    // She took the account over, so she signs in herself too.
    $lena->forceFill(['email_verified_at' => now()])->save();
    $profile = $lena->careerProfile();
    $profile->update(['headline' => 'Backend developer', 'summary' => 'I write PHP.']);
    $job = $profile->experiences()->create([
        'title' => 'Senior developer', 'employer' => 'Nordlicht Logistik', 'city' => 'Hamburg', 'country' => 'DE',
        'starts_on' => '2022-01-01', 'achievements' => ['Made the queue faster', 'Moved four services to Laravel'], 'position' => 1,
    ]);
    $resume = resumeFor($lena);

    return [$coach, $lena, $job, $resume];
}

/** Signs in as $candidate the way a coach does, from the workspace. */
function coaching(User $coach, User $candidate): void
{
    test()->actingAs($candidate)->withSession([Coaching::SESSION_KEY => $coach->id]);
}

/** The key Reviewing::texts() gives the text that reads $text. */
function textKey(Resume|CoverLetter $document, string $text): string
{
    $match = array_values(array_filter(Reviewing::texts($document), fn (array $item): bool => $item['text'] === $text));
    expect($match)->not->toBeEmpty();

    return $match[0]['key'];
}

describe('A coach reviewing a CV', function (): void {
    it('shows the notes panel to the coach, and lists the CV\'s texts to comment on', function (): void {
        [$coach, $lena, , $resume] = reviewSetup();
        coaching($coach, $lena);

        $this->get(route('resumes.edit', ['id' => $resume->id]))->assertOk()->assertSee('Coaching notes');
        Livewire::test(Notes::class, ['type' => 'resume', 'documentId' => $resume->id])
            ->assertSee('Headline: Backend developer')
            ->assertSee('Summary: I write PHP.')
            ->assertSee('Work experience · Senior developer: Made the queue faster');
    });

    it('adds comments on the whole CV or one text, and suggestions starting from the current wording', function (): void {
        [$coach, $lena, $job, $resume] = reviewSetup();
        coaching($coach, $lena);

        $panel = Livewire::test(Notes::class, ['type' => 'resume', 'documentId' => $resume->id])
            ->set('wording', 'Strong start. Add numbers where you can.')
            ->call('add')
            ->assertHasNoErrors()
            ->set('kind', ReviewNote::SUGGESTION)
            ->set('target', textKey($resume, 'Made the queue faster'))
            ->assertSet('wording', 'Made the queue faster')
            ->set('wording', 'Cut order processing time by 40% with a new queue design')
            ->call('add')
            ->assertHasNoErrors()
            ->assertSee('Cut order processing time by 40%');

        $notes = ReviewNote::query()->oldest('id')->get();
        expect($notes)->toHaveCount(2)
            ->and($notes[0]->kind)->toBe(ReviewNote::COMMENT)
            ->and($notes[0]->target_type)->toBeNull()
            ->and($notes[0]->author_id)->toBe($coach->id)
            ->and($notes[0]->user_id)->toBe($lena->id)
            ->and($notes[1]->target_type)->toBe(Experience::class)
            ->and($notes[1]->target_id)->toBe($job->id)
            ->and($notes[1]->field)->toBe('achievements')
            ->and($notes[1]->original)->toBe('Made the queue faster');

        $panel->set('kind', ReviewNote::SUGGESTION)->set('target', '')->set('wording', 'Something')->call('add')->assertHasErrors('wording');
        $panel->set('target', textKey($resume, 'I write PHP.'))->set('wording', 'I write PHP.')->call('add')->assertHasErrors('wording');
    });

    it('starts a suggestion from the newly chosen text when the coach switches texts before editing', function (): void {
        [$coach, $lena, , $resume] = reviewSetup();
        coaching($coach, $lena);

        $panel = Livewire::test(Notes::class, ['type' => 'resume', 'documentId' => $resume->id])
            ->set('kind', ReviewNote::SUGGESTION)
            ->set('target', textKey($resume, 'Made the queue faster'))
            ->assertSet('wording', 'Made the queue faster')
            ->set('target', textKey($resume, 'Moved four services to Laravel'))
            ->assertSet('wording', 'Moved four services to Laravel');

        // Wording the coach wrote is kept when they switch.
        $panel->set('wording', 'My own wording')->set('target', textKey($resume, 'I write PHP.'))->assertSet('wording', 'My own wording');
    });

    it('lets the coach take back their open notes only', function (): void {
        [$coach, $lena, , $resume] = reviewSetup();
        coaching($coach, $lena);
        $panel = Livewire::test(Notes::class, ['type' => 'resume', 'documentId' => $resume->id])->set('wording', 'A note')->call('add');
        $note = ReviewNote::query()->sole();
        $note->update(['status' => ReviewNote::DONE]);

        $panel->call('remove', $note->id);
        expect(ReviewNote::query()->count())->toBe(1);

        $note->update(['status' => ReviewNote::OPEN]);
        $panel->call('remove', $note->id);
        expect(ReviewNote::query()->count())->toBe(0);
    });

    it('writes no notes outside coaching, and answers none while coaching', function (): void {
        [$coach, $lena, , $resume] = reviewSetup();
        $note = $resume->reviewNotes()->create(['user_id' => $lena->id, 'author_id' => $coach->id, 'kind' => ReviewNote::COMMENT, 'body' => 'Hi', 'status' => ReviewNote::OPEN]);

        Livewire::actingAs($lena)->test(Notes::class, ['type' => 'resume', 'documentId' => $resume->id])->set('wording', 'My own note')->call('add')->assertForbidden();
        coaching($coach, $lena);
        Livewire::test(Notes::class, ['type' => 'resume', 'documentId' => $resume->id])->call('done', $note->id)->assertForbidden();
        expect($note->fresh()?->status)->toBe(ReviewNote::OPEN);
    });
});

describe('The candidate answering', function (): void {
    it('accepts a suggestion, which rewrites the text in the profile and so on the CV', function (): void {
        [$coach, $lena, $job, $resume] = reviewSetup();
        coaching($coach, $lena);
        Livewire::test(Notes::class, ['type' => 'resume', 'documentId' => $resume->id])
            ->set('kind', ReviewNote::SUGGESTION)
            ->set('target', textKey($resume, 'Made the queue faster'))
            ->set('wording', 'Cut order processing time by 40% with a new queue design')
            ->call('add');
        session()->forget(Coaching::SESSION_KEY);

        $this->actingAs($lena)->get(route('resumes.edit', ['id' => $resume->id]))->assertSee('Coaching notes')->assertSee('Suggested wording');
        Livewire::test(Notes::class, ['type' => 'resume', 'documentId' => $resume->id])->call('accept', ReviewNote::query()->sole()->id)->assertHasNoErrors()->assertDispatched('resume-saved');

        expect($job->fresh()?->achievements)->toBe(['Cut order processing time by 40% with a new queue design', 'Moved four services to Laravel'])
            ->and(ReviewNote::query()->sole()->status)->toBe(ReviewNote::ACCEPTED);
        $section = collect(ResumeDocument::for($resume->fresh())->sections())->firstWhere('key', 'experiences');
        expect($section['content']->first()->achievements[0] ?? null)->toBe('Cut order processing time by 40% with a new queue design');
    });

    it('keeps a suggestion open when the text changed meanwhile', function (): void {
        [$coach, $lena, $job, $resume] = reviewSetup();
        $note = $resume->reviewNotes()->create([
            'user_id' => $lena->id, 'author_id' => $coach->id, 'kind' => ReviewNote::SUGGESTION, 'target_type' => Experience::class, 'target_id' => $job->id,
            'field' => 'achievements', 'label' => 'Work experience', 'original' => 'Made the queue faster', 'body' => 'New wording', 'status' => ReviewNote::OPEN,
        ]);
        $job->update(['achievements' => ['Made the queue much faster', 'Moved four services to Laravel']]);

        Livewire::actingAs($lena)->test(Notes::class, ['type' => 'resume', 'documentId' => $resume->id])->call('accept', $note->id)->assertHasErrors('notes');
        expect($note->fresh()?->status)->toBe(ReviewNote::OPEN)
            ->and($job->fresh()?->achievements[0])->toBe('Made the queue much faster');
    });

    it('rejects suggestions and marks comments done, leaving the profile as it was', function (): void {
        [$coach, $lena, $job, $resume] = reviewSetup();
        $suggestion = $resume->reviewNotes()->create([
            'user_id' => $lena->id, 'author_id' => $coach->id, 'kind' => ReviewNote::SUGGESTION, 'target_type' => Experience::class, 'target_id' => $job->id,
            'field' => 'achievements', 'original' => 'Made the queue faster', 'body' => 'New wording', 'status' => ReviewNote::OPEN,
        ]);
        $comment = $resume->reviewNotes()->create(['user_id' => $lena->id, 'author_id' => $coach->id, 'kind' => ReviewNote::COMMENT, 'body' => 'Add numbers', 'status' => ReviewNote::OPEN]);

        Livewire::actingAs($lena)->test(Notes::class, ['type' => 'resume', 'documentId' => $resume->id])
            ->call('reject', $suggestion->id)
            ->call('done', $comment->id)
            ->assertSee('No open notes from your coach.')
            ->assertSee('2 notes answered');
        expect($job->fresh()?->achievements[0])->toBe('Made the queue faster');
    });

    it('never rewrites someone else\'s profile, whatever a note points at', function (): void {
        [$coach, $lena, , $resume] = reviewSetup();
        $other = candidate();
        $theirs = $other->careerProfile()->experiences()->create(['title' => 'Chef', 'employer' => 'Elsewhere', 'city' => '', 'country' => '', 'starts_on' => '2020-01-01', 'achievements' => ['Cooked'], 'position' => 1]);
        $note = $resume->reviewNotes()->create([
            'user_id' => $lena->id, 'author_id' => $coach->id, 'kind' => ReviewNote::SUGGESTION, 'target_type' => Experience::class, 'target_id' => $theirs->id,
            'field' => 'achievements', 'original' => 'Cooked', 'body' => 'Hacked', 'status' => ReviewNote::OPEN,
        ]);

        expect(Reviewing::apply($note))->toBeFalse()
            ->and($theirs->fresh()?->achievements)->toBe(['Cooked']);
    });

    it('lists open notes on the dashboard with a link to each CV, but not for the coach', function (): void {
        [$coach, $lena, , $resume] = reviewSetup();
        $resume->reviewNotes()->create(['user_id' => $lena->id, 'author_id' => $coach->id, 'kind' => ReviewNote::COMMENT, 'body' => 'Hi', 'status' => ReviewNote::OPEN]);

        $this->actingAs($lena)->get(route('dashboard'))->assertSee('Notes from your coach')->assertSee(route('resumes.edit', ['id' => $resume->id]))->assertSee('1 open note');
        coaching($coach, $lena);
        $this->get(route('dashboard'))->assertDontSee('Notes from your coach');
    });

    it('deletes the notes with their CV or letter, and the dashboard still works if one is left', function (): void {
        [$coach, $lena, , $resume] = reviewSetup();
        $letter = readyLetter($lena);
        $note = ['user_id' => $lena->id, 'author_id' => $coach->id, 'kind' => ReviewNote::COMMENT, 'body' => 'Hi', 'status' => ReviewNote::OPEN];
        $resume->reviewNotes()->create($note);
        $letter->reviewNotes()->create($note);

        $resume->delete();
        $letter->delete();
        expect(ReviewNote::query()->count())->toBe(0);

        // A note whose document went some other way, such as a cascade in the database.
        ReviewNote::query()->forceCreate([...$note, 'reviewable_type' => Resume::class, 'reviewable_id' => 999999]);
        $this->actingAs($lena)->get(route('dashboard'))->assertOk()->assertDontSee('Notes from your coach');
    });

    it('shows no notes panel on a CV nobody has reviewed', function (): void {
        [, $lena, , $resume] = reviewSetup();

        $this->actingAs($lena)->get(route('resumes.edit', ['id' => $resume->id]))->assertOk()->assertDontSee('Coaching notes');
    });
});

describe('Cover letters', function (): void {
    it('keeps the notes field apart from the letter\'s own text field on the letter page', function (): void {
        [$coach, $lena] = reviewSetup();
        $letter = readyLetter($lena);
        coaching($coach, $lena);

        $html = $this->get(route('letters.edit', ['id' => $letter->id]))->assertOk()->assertSee('Coaching notes')->getContent();
        expect(substr_count((string) $html, 'id="body"'))->toBe(1);
    });

    it('rewords one paragraph of a letter when the candidate accepts', function (): void {
        [$coach, $lena] = reviewSetup();
        $letter = readyLetter($lena, ['subject' => 'Application as backend developer', 'body' => "Dear Ms Berg,\n\nI am writing to apply.\n\nKind regards"]);
        coaching($coach, $lena);

        Livewire::test(Notes::class, ['type' => 'letter', 'documentId' => $letter->id])
            ->set('kind', ReviewNote::SUGGESTION)
            ->set('target', textKey($letter, 'I am writing to apply.'))
            ->set('wording', 'Your queue platform is exactly the work I want to do next.')
            ->call('add')
            ->assertHasNoErrors();
        session()->forget(Coaching::SESSION_KEY);

        Livewire::actingAs($lena)->test(Notes::class, ['type' => 'letter', 'documentId' => $letter->id])->call('accept', ReviewNote::query()->sole()->id)->assertHasNoErrors();
        expect($letter->fresh()?->body)->toBe("Dear Ms Berg,\n\nYour queue platform is exactly the work I want to do next.\n\nKind regards");
    });
});

describe('Cover letters, paragraph by paragraph', function (): void {
    it('rewords the paragraph itself, not the same words inside another one', function (): void {
        [$coach, $lena] = reviewSetup();
        $letter = readyLetter($lena, ['body' => "I wanted to say thank you. Thank you.\n\nThank you.\n\nKind regards"]);
        $note = $letter->reviewNotes()->create([
            'user_id' => $lena->id, 'author_id' => $coach->id, 'kind' => ReviewNote::SUGGESTION, 'target_type' => CoverLetter::class, 'target_id' => $letter->id,
            'field' => 'body', 'label' => 'Letter', 'original' => 'Thank you.', 'body' => 'Thank you for your time.', 'status' => ReviewNote::OPEN,
        ]);

        expect(Reviewing::apply($note))->toBeTrue()
            ->and($letter->fresh()?->body)->toBe("I wanted to say thank you. Thank you.\n\nThank you for your time.\n\nKind regards");
    });
});

describe('The demo workspace', function (): void {
    it('fills a coach\'s workspace with ten fictional candidates, each with a CV, once', function (): void {
        $coach = User::factory()->create(['email' => 'coach@example.com']);

        $this->artisan('careercraft:demo-workspace', ['email' => 'coach@example.com'])->expectsOutputToContain('Added 10 fictional candidates')->assertSuccessful();
        $workspace = Coaching::workspaceOf($coach);
        expect($workspace?->candidates()->count())->toBe(10)
            ->and($workspace?->candidates()->whereHas('resumes')->count())->toBe(10)
            ->and($workspace?->candidates()->pluck('email')->every(fn (string $email): bool => str_ends_with($email, '@example.com')))->toBeTrue();

        $this->artisan('careercraft:demo-workspace', ['email' => 'coach@example.com'])->expectsOutputToContain('Added 0')->assertSuccessful();
        $this->artisan('careercraft:demo-workspace', ['email' => 'nobody@example.com'])->assertFailed();
    });
});
