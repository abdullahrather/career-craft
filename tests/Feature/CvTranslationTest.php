<?php

declare(strict_types=1);

use App\Ai\Agents\FactChecker;
use App\Ai\Agents\FactVerifier;
use App\Ai\Agents\Writer;
use App\Ai\AiRunner;
use App\Ai\AiSettings;
use App\Ai\FactGuard;
use App\Jobs\TranslateText;
use App\Livewire\Resumes\Editor;
use App\Livewire\Resumes\Translation;
use App\Models\Resume;
use App\Models\ResumeTranslation;
use App\Models\TailoredChange;
use App\Models\User;
use App\Resumes\DocxWriter;
use App\Resumes\ResumeDocument;
use App\Resumes\Translating;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Prompts\AgentPrompt;
use Livewire\Livewire;

/** A translation of one text of the CV into German, in the given state. */
function translated(Resume $resume, string $original, string $suggestion, string $status = TailoredChange::ACCEPTED, array $extra = []): ResumeTranslation
{
    return $resume->translations()->create([
        'language' => 'de',
        'label' => 'Test',
        'position' => $resume->translations()->count() + 1,
        'original' => $original,
        'suggestion' => $suggestion,
        'checked' => true,
        'status' => $status,
        ...$extra,
    ]);
}

/** The text of the CV's page, as one line. */
function pageText(User $user, Resume $resume): string
{
    return (string) preg_replace('/\s+/', ' ', strip_tags(cvPage($user, $resume->id)->getContent()));
}

describe('Finding what to translate', function (): void {
    it('lists the English texts a German CV shows, once each and in order, and nothing for an English CV', function (): void {
        $user = candidate();

        expect(array_column(Translating::pending(resumeFor($user, language: 'de')), 'text'))->toBe([
            'Product designer',
            'I design tools that people in logistics use every day.',
            'Senior product designer',
            'Raised task completion by 25%',
            'Bachelor of Arts',
            'Communication design',
            'German',
        ])
            ->and(Translating::pending(resumeFor($user, language: 'en')))->toBe([]);
    });

    it('skips hidden sections, texts already in German, and texts that have a translation', function (): void {
        $user = candidate();
        $user->careerProfile()->update(['summary' => 'Ich gestalte Werkzeuge für die Logistik, die jeden Tag genutzt werden.']);
        $resume = resumeFor($user, language: 'de', settings: ['hidden' => ['educations', 'languages']]);
        translated($resume, 'Product designer', 'Produktdesigner', TailoredChange::REJECTED);

        expect(array_column(Translating::pending($resume), 'text'))->toBe(['Senior product designer', 'Raised task completion by 25%']);
    });

    it('labels each text with where it is on the CV', function (): void {
        $pending = collect(Translating::pending(resumeFor(candidate(), language: 'de')))->pluck('label', 'text');

        expect($pending['Product designer'])->toBe('Headline')
            ->and($pending['Raised task completion by 25%'])->toBe('Work experience · Senior product designer')
            ->and($pending['German'])->toBe('Languages');
    });

    it('queues a translation per text, retries failed ones and drops outdated ones', function (): void {
        Queue::fake();
        $user = candidate();
        $resume = resumeFor($user, language: 'de');
        translated($resume, 'Raised task completion by 25%', '', TailoredChange::FAILED);
        translated($resume, 'A bullet point the profile no longer has', 'Ein alter Punkt');

        Translating::start($resume);

        expect($resume->translations()->pluck('status', 'original')->all())->toBe(array_fill_keys([
            'Product designer', 'I design tools that people in logistics use every day.', 'Senior product designer',
            'Raised task completion by 25%', 'Bachelor of Arts', 'Communication design', 'German',
        ], TailoredChange::WAITING));
        Queue::assertPushed(TranslateText::class, 7);
    });
});

describe('Translating a text', function (): void {
    beforeEach(function (): void {
        FactChecker::fake(fn (): array => ['claims' => []]);
        FactVerifier::fake(fn (): array => ['fact' => '', 'reason' => '', 'backed' => false]);
        Queue::fake();
    });

    it('asks the AI for a German translation, then checks the facts', function (): void {
        Writer::fake([['text' => 'Abschlussrate von Aufgaben um 25 % gesteigert']]);
        $resume = resumeFor(candidate(), language: 'de');
        Translating::start($resume);
        $translation = $resume->translations()->where('original', 'Raised task completion by 25%')->sole();

        (new TranslateText($translation))->handle(app(AiRunner::class), app(FactGuard::class));

        expect($translation->fresh()->only('status', 'suggestion', 'flags', 'checked'))->toBe(['status' => TailoredChange::READY, 'suggestion' => 'Abschlussrate von Aufgaben um 25 % gesteigert', 'flags' => [], 'checked' => true]);
        Writer::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->prompt === '<text>Raised task completion by 25%</text>' && str_contains($prompt->agent->instructions(), 'into German'));
        FactChecker::assertPromptedTimes(1);
    });

    it('marks a text the AI left as it was, and fails when the AI fails or the allowance runs out', function (): void {
        $user = candidate();
        $resume = resumeFor($user, language: 'de');
        Translating::start($resume);
        [$first, $second, $third] = $resume->translations()->get()->all();

        Writer::fake([['text' => 'Product designer']]);
        (new TranslateText($first))->handle(app(AiRunner::class), app(FactGuard::class));
        Writer::fake(fn () => throw new ProviderOverloadedException('Overloaded'));
        (new TranslateText($second))->handle(app(AiRunner::class), app(FactGuard::class));
        (new AiSettings(dailyTokens: 100))->save();
        useToday($user, 100);
        (new TranslateText($third))->handle(app(AiRunner::class), app(FactGuard::class));

        expect($first->fresh()->status)->toBe(TailoredChange::UNCHANGED)
            ->and($second->fresh()->only('status', 'error'))->toBe(['status' => TailoredChange::FAILED, 'error' => 'ai'])
            ->and($third->fresh()->only('status', 'error'))->toBe(['status' => TailoredChange::FAILED, 'error' => 'limit']);
    });
});

describe('A translated CV', function (): void {
    it('shows the accepted translations everywhere, and keeps names, rejected and waiting ones as they are', function (): void {
        $user = candidate();
        $resume = resumeFor($user, language: 'de');
        translated($resume, 'Product designer', 'Produktdesignerin');
        translated($resume, 'I design tools that people in logistics use every day.', 'Ich gestalte Werkzeuge, die Menschen in der Logistik täglich nutzen.');
        translated($resume, 'Senior product designer', 'Senior Produktdesignerin');
        translated($resume, 'Raised task completion by 25%', 'Abschlussrate um 25 % gesteigert');
        translated($resume, 'German', 'Deutsch');
        translated($resume, 'Bachelor of Arts', 'Bachelor der Künste', TailoredChange::REJECTED);
        translated($resume, 'Communication design', 'Kommunikationsdesign', TailoredChange::READY);

        $text = pageText($user, $resume);

        expect($text)->toContain('Produktdesignerin')
            ->toContain('Ich gestalte Werkzeuge, die Menschen in der Logistik täglich nutzen.')
            ->toContain('Senior Produktdesignerin')
            ->toContain('Abschlussrate um 25 % gesteigert')
            ->toContain('Deutsch (Muttersprache)')
            ->toContain('Hafenblick Studio')
            ->toContain('Bachelor of Arts, Communication design')
            ->not->toContain('Raised task completion');
        expect($user->careerProfile()->headline)->toBe('Product designer');
    });

    it('shows the profile\'s text again once it changes, until that is translated too', function (): void {
        $user = candidate();
        $resume = resumeFor($user, language: 'de');
        translated($resume, 'Product designer', 'Produktdesignerin');
        $user->careerProfile()->update(['headline' => 'Lead product designer']);

        expect(pageText($user, $resume))->toContain('Lead product designer')->not->toContain('Produktdesignerin')
            ->and(array_column(Translating::pending($resume), 'text'))->toContain('Lead product designer');
    });

    it('only shows translations while the CV is in their language', function (): void {
        $user = candidate();
        $resume = resumeFor($user, language: 'de');
        translated($resume, 'Product designer', 'Produktdesignerin');
        $resume->update(['language' => 'en']);

        expect(pageText($user, $resume->fresh()))->toContain('Product designer')->not->toContain('Produktdesignerin');
    });

    it('puts the translations in the Word file too', function (): void {
        $user = candidate();
        $resume = resumeFor($user, 'lebenslauf', 'de');
        translated($resume, 'Product designer', 'Produktdesignerin');
        translated($resume, 'Raised task completion by 25%', 'Abschlussrate um 25 % gesteigert');

        $path = (string) tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($path, (new DocxWriter)->write(ResumeDocument::for($resume)));
        $zip = new ZipArchive;
        $zip->open($path);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        unlink($path);

        expect($xml)->toContain('Produktdesignerin')
            ->toContain('Abschlussrate um 25 % gesteigert');
    });
});

describe('The translation card', function (): void {
    it('offers to translate a German CV with English content, and not an English one', function (): void {
        Queue::fake();
        $user = candidate();
        $resume = resumeFor($user, language: 'de');

        Livewire::actingAs($user)->test(Translation::class, ['resumeId' => resumeFor($user)->id])->assertDontSee('Translate to');
        Livewire::actingAs($user)->test(Translation::class, ['resumeId' => $resume->id])
            ->assertSee('7 texts on this CV are not in German yet.')
            ->call('translate')
            ->assertSee('Translating and checking 7 more texts');

        Queue::assertPushed(TranslateText::class, 7);
    });

    it('appears when the editor switches the CV to German', function (): void {
        $user = candidate();
        $resume = resumeFor($user);
        $card = Livewire::actingAs($user)->test(Translation::class, ['resumeId' => $resume->id])->assertDontSee('Translate to');

        Livewire::actingAs($user)->test(Editor::class, ['resumeId' => $resume->id])->set('language', 'de')->assertDispatched('resume-saved');
        $card->dispatch('resume-saved')->assertSee('Translate to German');
    });

    it('stops at the AI allowance before asking anything', function (): void {
        Queue::fake();
        $user = candidate();
        (new AiSettings(dailyTokens: 100))->save();
        useToday($user, 100);

        Livewire::actingAs($user)->test(Translation::class, ['resumeId' => resumeFor($user, language: 'de')->id])
            ->call('translate')
            ->assertHasErrors('translation');

        Queue::assertNothingPushed();
    });

    it('accepts, edits, rejects and undoes, and keeps a flagged suggestion until it is confirmed', function (): void {
        $user = candidate();
        $resume = resumeFor($user, language: 'de');
        $plain = translated($resume, 'Product designer', 'Produktdesignerin', TailoredChange::READY);
        $flagged = translated($resume, 'Raised task completion by 25%', 'Abschlussrate um 30 % gesteigert', TailoredChange::READY, ['flags' => [['quote' => '30', 'kind' => 'number']]]);
        $edited = translated($resume, 'Senior product designer', 'Leitende Produktdesignerin', TailoredChange::READY);

        $card = Livewire::actingAs($user)->test(Translation::class, ['resumeId' => $resume->id])
            ->call('acceptAll')
            ->assertHasErrors('translation')
            ->call('acceptEdited', $edited->id, '  Senior Produktdesignerin ')
            ->call('acceptEdited', $plain->id, '')
            ->assertHasErrors('translation');
        expect($plain->fresh()->status)->toBe(TailoredChange::ACCEPTED)
            ->and($flagged->fresh()->status)->toBe(TailoredChange::READY)
            ->and($edited->fresh()->only('status', 'suggestion'))->toBe(['status' => TailoredChange::ACCEPTED, 'suggestion' => 'Senior Produktdesignerin']);

        $card->call('accept', $flagged->id)->assertHasErrors('translation')
            ->call('confirm', $flagged->id)->call('accept', $flagged->id)->assertDispatched('resume-saved')
            ->call('reject', $plain->id);
        expect($flagged->fresh()->status)->toBe(TailoredChange::ACCEPTED)
            ->and($plain->fresh()->status)->toBe(TailoredChange::REJECTED);
    });

    it('moves an accepted translation out of the review list, and says when nothing is left', function (): void {
        $user = candidate();
        $resume = resumeFor($user, settings: ['hidden' => ['summary', 'experiences', 'educations', 'languages']]);
        $resume->update(['language' => 'de']);
        $user->careerProfile()->update(['headline' => 'Product designer']);
        $translation = translated($resume, 'Product designer', 'Produktdesignerin', TailoredChange::READY);

        $card = Livewire::actingAs($user)->test(Translation::class, ['resumeId' => $resume->id])
            ->assertSeeHtml('wire:click="accept('.$translation->id.')"')
            ->call('accept', $translation->id);

        $card->assertDontSeeHtml('wire:click="accept('.$translation->id.')"')
            ->assertSee('One translation accepted')
            ->assertSee('All texts on this CV are in German.')
            ->assertSeeHtml('wire:click="reject('.$translation->id.')"');
    });

    it('lists what the AI kept as it was, and lets the candidate translate it after all', function (): void {
        $user = candidate();
        $resume = resumeFor($user, language: 'de');
        $kept = translated($resume, 'German', '', TailoredChange::UNCHANGED);

        Livewire::actingAs($user)->test(Translation::class, ['resumeId' => $resume->id])
            ->assertSee('One text was kept as it was')
            ->call('acceptEdited', $kept->id, 'Deutsch')
            ->assertHasNoErrors();

        expect($kept->fresh()->only('status', 'suggestion'))->toBe(['status' => TailoredChange::ACCEPTED, 'suggestion' => 'Deutsch'])
            ->and(pageText($user, $resume))->toContain('Deutsch (Muttersprache)');
    });

    it('is only for the CV\'s owner', function (): void {
        $resume = resumeFor(candidate(), language: 'de');
        $translation = translated($resume, 'Product designer', 'Produktdesignerin', TailoredChange::READY);
        $someoneElse = User::factory()->create();

        Livewire::actingAs($someoneElse)->test(Translation::class, ['resumeId' => $resume->id])->assertNotFound();
        Livewire::actingAs($someoneElse)->test(Translation::class, ['resumeId' => resumeFor($someoneElse, language: 'de')->id])
            ->call('accept', $translation->id)
            ->assertNotFound();
        expect($translation->fresh()->status)->toBe(TailoredChange::READY);
    });
});
