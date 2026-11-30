<?php

declare(strict_types=1);

use App\Livewire\Profile\Photo;
use App\Livewire\Resumes\Editor;
use App\Livewire\Resumes\Index;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Resumes\ResumeDocument;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

describe('CV pages', function (): void {
    it('are for signed-in people, and each CV only for its owner', function (): void {
        $resume = resumeFor(candidate());
        $this->get('/resumes')->assertRedirect('/login');

        $someoneElse = User::factory()->create();
        $this->actingAs($someoneElse)->get("/resumes/{$resume->id}")->assertNotFound();
        $this->actingAs($someoneElse)->get("/resumes/{$resume->id}/preview")->assertNotFound();
        Livewire::actingAs($someoneElse)->test(Editor::class, ['resumeId' => $resume->id])->assertNotFound();
        Livewire::actingAs($someoneElse)->test(Index::class)->call('delete', $resume->id)->assertNotFound();

        $this->actingAs($resume->user)->get("/resumes/{$resume->id}")->assertOk()->assertSee('Design roles');
    });

    it('previews the CV as the PDF it downloads as, so its pages are the file\'s', function (): void {
        $user = candidate();
        $resume = resumeFor($user);
        Http::fake(['gotenberg:3000/*' => Http::response('%PDF-1.7 three pages', 200, ['Content-Type' => 'application/pdf'])]);

        $this->actingAs($user)->get("/resumes/{$resume->id}/preview")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline')
            ->assertContent('%PDF-1.7 three pages');
        // Made from the same page as a saved version, with its fonts sent along.
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/forms/chromium/convert/html')
            && collect($request->data())->pluck('filename')->filter()->values()->all() === ['index.html', 'source-serif-4-400.woff2', 'source-serif-4-600.woff2', 'source-serif-4-700.woff2']);
        expect(ResumeVersion::query()->count())->toBe(0);
    });

    it('says what to start when the PDF service isn\'t running', function (): void {
        $user = candidate();
        Http::fake(['gotenberg:3000/*' => Http::response('down', 503)]);

        $this->actingAs($user)->get('/resumes/'.resumeFor($user)->id.'/preview')
            ->assertStatus(503)
            ->assertSee('Check that the PDF service is running: docker compose up -d gotenberg');
    });

    it('makes a new CV from a template, with that template\'s defaults', function (): void {
        $user = candidate();

        Livewire::actingAs($user)->test(Index::class)
            ->set('name', 'Design roles, German')
            ->set('language', 'de')
            ->set('template', 'lebenslauf')
            ->call('create')
            ->assertRedirect(route('resumes.edit', ['id' => $user->resumes()->sole()->id]));

        expect($user->resumes()->sole()->look())->toMatchArray(['font' => 'ibm-plex-sans', 'photo' => true, 'signature' => true, 'pages' => 2]);
    });

    it('lists the CVs in German too, and deletes one', function (): void {
        $resume = resumeFor(candidate());
        $this->actingAs(User::factory()->create(['locale' => 'de']))->get('/resumes')->assertOk()->assertSee('Neuer Lebenslauf');

        Livewire::actingAs($resume->user)->test(Index::class)->assertSee('Design roles')->call('delete', $resume->id);
        expect(Resume::query()->count())->toBe(0);
    });
});

describe('The CV itself', function (): void {
    it('comes in English and German from the same profile', function (): void {
        $user = candidate();
        app()->setLocale('en');

        cvPage($user, resumeFor($user)->id)
            ->assertSee('Work experience')
            ->assertSee('Mar 2021 – Present')
            ->assertSee('German (Native speaker)');

        cvPage($user, resumeFor($user, 'lebenslauf', 'de')->id)
            ->assertSee('Lebenslauf')
            ->assertSee('Persönliche Daten')
            ->assertSee('Berufserfahrung')
            ->assertSee('03/2021 – heute')
            ->assertSee('Note: 1.7')
            ->assertSee('Muttersprache');

        // Rendering in German leaves the visitor's own language alone.
        expect(App::getLocale())->toBe('en');
    });

    it('shows the sections in the chosen order, without hidden or empty ones', function (): void {
        $user = candidate();
        $editor = Livewire::actingAs($user)->test(Editor::class, ['resumeId' => resumeFor($user)->id])
            ->call('move', 'skills', -1)
            ->call('move', 'skills', -1)
            ->call('toggle', 'educations');

        $html = cvPage($user, $editor->get('resumeId'))->getContent();
        expect(strpos($html, '<h2>Skills</h2>'))->toBeLessThan(strpos($html, '<h2>Work experience</h2>'))
            ->and($html)->not->toContain('HAW Hamburg')
            ->and($html)->not->toContain('<h2>Projects</h2>');
    });

    it('puts the photo and the signature line on a Lebenslauf only when chosen', function (): void {
        Storage::fake('local');
        $user = candidate();
        Livewire::actingAs($user)->test(Photo::class)->set('photo', UploadedFile::fake()->image('me.jpg', 600, 800))->call('save');
        $resume = resumeFor($user, 'lebenslauf', 'de');

        cvPage($user, $resume->id)
            ->assertSee('src="data:image/jpeg;base64,', escape: false)
            ->assertSee('Hamburg, '.now()->locale('de')->translatedFormat('j. F Y'));

        $resume->update(['settings' => [...$resume->settings, 'photo' => false, 'signature' => false]]);
        cvPage($user, $resume->id)
            ->assertDontSee('data:image/jpeg', escape: false)
            ->assertDontSee('class="signature-line"', escape: false);
    });

    it('renders every template with the profile in reading order', function (string $template): void {
        $user = candidate();
        $text = strip_tags(cvPage($user, resumeFor($user, $template)->id)->getContent());

        expect($text)->toContain('Lena Brandt')
            ->and(strpos($text, 'Senior product designer'))->toBeLessThan(strpos($text, 'Raised task completion by 25%'))
            ->and($text)->toContain('Figma');
    })->with(array_keys(Resume::TEMPLATES));
});

describe('The editor', function (): void {
    it('saves each change, and a new template brings its own font and colour', function (): void {
        $user = candidate();
        $resume = resumeFor($user);

        Livewire::actingAs($user)->test(Editor::class, ['resumeId' => $resume->id])
            ->set('accent', '#166534')
            ->set('pages', '1')
            ->assertDispatched('resume-saved')
            ->set('template', 'modern')
            ->assertSet('font', 'instrument-sans')
            ->assertSet('accent', '#0f766e')
            ->set('template', 'lebenslauf')
            ->assertSet('photo', true)
            ->assertSet('signature', true)
            ->set('template', 'modern')
            ->assertSet('signature', false);

        expect($resume->fresh()->look())->toMatchArray(['font' => 'instrument-sans', 'accent' => '#0f766e', 'pages' => 1])
            ->and($resume->fresh()->template)->toBe('modern');
    });

    it('only offers the signature line where the template has one', function (): void {
        $user = candidate();

        Livewire::actingAs($user)->test(Editor::class, ['resumeId' => resumeFor($user)->id])
            ->assertDontSee('Add a place, date and signature line')
            ->set('template', 'lebenslauf')
            ->assertSee('Add a place, date and signature line');
    });

    it('keeps saving the other settings while one field is invalid', function (): void {
        $user = candidate();
        $resume = resumeFor($user);

        Livewire::actingAs($user)->test(Editor::class, ['resumeId' => $resume->id])
            ->set('name', '')
            ->assertHasErrors('name')
            ->set('accent', '#166534')
            ->call('toggle', 'skills')
            ->assertHasErrors('name')
            ->assertDispatched('resume-saved');

        $resume->refresh();
        expect($resume->name)->toBe('Design roles')
            ->and($resume->look()['accent'])->toBe('#166534')
            ->and($resume->look()['hidden'])->toBe(['skills']);
    });

    it('only takes the fonts, colours and sections it offers', function (): void {
        $user = candidate();
        $resume = resumeFor($user);

        Livewire::actingAs($user)->test(Editor::class, ['resumeId' => $resume->id])
            ->set('accent', '#ffff00')->assertHasErrors('accent')
            ->set('font', 'Comic Sans')->assertHasErrors('font')
            ->set('hidden', ['passwords'])->assertHasErrors('hidden.0');

        expect($resume->fresh()->look()['accent'])->toBe('#1f2937');
    });
});

describe('Templates for a field or career stage', function (): void {
    it('offers the templates under their group headings', function (): void {
        Livewire::actingAs(candidate())->test(Index::class)
            ->assertSeeInOrder(['For any role', 'Classic', 'Compact', 'For your field', 'Developer', 'Analyst', 'Academic', 'For your career stage', 'Entry level', 'For a country', 'German Lebenslauf']);
    });

    it('start with the section order that suits them, and keep the usual one elsewhere', function (): void {
        expect(Resume::defaults('developer')['sections'])->toBe(['summary', 'skills', 'projects', 'experiences', 'educations', 'certifications', 'languages'])
            ->and(Resume::defaults('entry')['sections'])->toBe(['summary', 'educations', 'projects', 'skills', 'experiences', 'certifications', 'languages'])
            ->and(Resume::defaults('academic')['sections'][1])->toBe('educations')
            ->and(Resume::defaults('classic')['sections'])->toBe(Resume::SECTIONS)
            ->and(Resume::defaults('lebenslauf')['sections'])->toBe(Resume::SECTIONS);

        // Each has every section once.
        foreach (Resume::TEMPLATES as $template => $look) {
            expect(Resume::defaults($template)['sections'])->toEqualCanonicalizing(Resume::SECTIONS);
        }
    });

    it('fills in sections missing from a saved CV in the template\'s order', function (): void {
        $user = candidate();
        $resume = resumeFor($user, 'entry', settings: ['sections' => ['experiences']]);

        expect($resume->look()['sections'])->toBe(['experiences', 'summary', 'educations', 'projects', 'skills', 'certifications', 'languages']);
    });

    it('bring their section order when picked in the editor, and keep what is hidden', function (): void {
        $user = candidate();
        $resume = resumeFor($user, settings: ['hidden' => ['links']]);

        Livewire::actingAs($user)->test(Editor::class, ['resumeId' => $resume->id])
            ->set('template', 'developer')
            ->assertSet('sections', Resume::defaults('developer')['sections'])
            ->assertSet('hidden', ['links']);

        expect($resume->fresh()->look()['sections'])->toBe(Resume::defaults('developer')['sections']);
    });

    it('shows the developer\'s skills as tags that still read as a list, before the work experience', function (): void {
        $user = candidate();
        $html = cvPage($user, resumeFor($user, 'developer')->id)->getContent();
        $text = (string) preg_replace('/\s+/', ' ', strip_tags($html));

        expect($html)->toContain('<span class="tag">Figma</span>')
            ->and($text)->toContain('Figma, User research')
            ->and(strpos($text, 'Figma'))->toBeLessThan(strpos($text, 'Senior product designer'));
    });

    it('groups the analyst\'s skills by level, best first, and puts figures in bold', function (): void {
        $user = candidate();
        $html = cvPage($user, resumeFor($user, 'analyst')->id)->getContent();
        $text = (string) preg_replace('/\s+/', ' ', strip_tags($html));

        expect($text)->toContain('Expert: Figma')
            ->and($text)->toContain('Very good: User research')
            ->and(strpos($text, 'Expert:'))->toBeLessThan(strpos($text, 'Very good:'))
            ->and($html)->toContain('Raised task completion by <strong>25%</strong>');
    });

    it('puts education first in the academic and entry-level CVs', function (string $template): void {
        $user = candidate();
        $text = strip_tags(cvPage($user, resumeFor($user, $template)->id)->getContent());

        expect(strpos($text, 'Education'))->toBeLessThan(strpos($text, 'Work experience'));
    })->with(['academic', 'entry']);

    it('bolds only the figures that measure a result, and escapes the rest', function (): void {
        expect(ResumeDocument::boldFigures('Grew revenue by 25% to €1.2m in 2023 for 50+ clients, 3x faster & <cheaper>'))
            ->toBe('Grew revenue by <strong>25%</strong> to <strong>€1.2m</strong> in 2023 for <strong>50+</strong> clients, <strong>3x</strong> faster &amp; &lt;cheaper&gt;')
            ->and(ResumeDocument::boldFigures('Senkte die Kosten um 12 % und sparte 40.000 € in 12 Monaten'))
            ->toBe('Senkte die Kosten um <strong>12 %</strong> und sparte <strong>40.000 €</strong> in 12 Monaten')
            ->and(ResumeDocument::boldFigures('Led 4 people since 2019'))->toBe('Led 4 people since 2019');
    });
});

it('keeps every template free of positioned elements, which PDF readers move to the end of the text', function (string $template): void {
    $css = (string) file_get_contents(resource_path("views/resumes/templates/{$template}.blade.php"));

    expect($css)->not->toMatch('/position:\s*(absolute|relative|fixed|sticky)/');
})->with(array_keys(Resume::TEMPLATES));

it('puts the classic CV\'s photo after the name, so the name is read first', function (): void {
    Storage::fake('local');
    $user = candidate();
    Storage::disk('local')->put('photos/lena.jpg', 'jpeg');
    $user->careerProfile()->forceFill(['photo_path' => 'photos/lena.jpg'])->save();
    $html = cvPage($user, resumeFor($user, 'classic', settings: ['photo' => true])->id)->getContent();

    expect(strpos($html, 'class="photo"'))->toBeGreaterThan(strpos($html, '<h1>Lena Brandt</h1>'));
});

describe('Visual templates', function (): void {
    it('shows a sketch of each template in the picker, and warns about the two-column one', function (): void {
        $html = Livewire::actingAs(candidate())->test(Index::class)->html();

        expect(substr_count($html, 'viewBox="0 0 48 64"'))->toBe(count(Resume::TEMPLATES))
            ->and(substr_count($html, 'Job portals can mix up the columns.'))->toBe(count(Resume::TWO_COLUMN));
    });

    it('start with the order that suits them', function (): void {
        expect(Resume::defaults('designer')['sections'])->toBe(['summary', 'projects', 'experiences', 'skills', 'educations', 'certifications', 'languages'])
            ->and(Resume::defaults('executive')['sections'])->toBe(['summary', 'experiences', 'educations', 'skills', 'certifications', 'languages', 'projects'])
            ->and(Resume::defaults('creative')['sections'])->toBe(Resume::SECTIONS)
            ->and(Resume::defaults('timeline')['sections'])->toBe(Resume::SECTIONS);
    });

    it('puts the creative CV\'s skills and languages in a sidebar after the main column, with contact details at the top', function (): void {
        $user = candidate();
        $html = cvPage($user, resumeFor($user, 'creative')->id)->getContent();
        $aside = (string) str($html)->after('<aside>')->before('</aside>');
        $text = (string) preg_replace('/\s+/', ' ', strip_tags($html));

        expect($aside)->toContain('Figma')->toContain('German')->not->toContain('Senior product designer')
            ->and(strpos($text, $user->careerProfile()->email))->toBeLessThan(strpos($text, 'Senior product designer'))
            ->and(strpos($text, 'Senior product designer'))->toBeLessThan(strpos($text, 'Figma'));
    });

    it('keeps hidden sections out of both creative columns', function (): void {
        $user = candidate();
        $html = cvPage($user, resumeFor($user, 'creative', settings: ['hidden' => ['skills', 'experiences']])->id)->getContent();

        expect($html)->not->toContain('Figma')->not->toContain('Senior product designer')->toContain('German');
    });
});

it('gives the creative CV one full-width column when the other would be empty', function (): void {
    $user = candidate();
    $noSidebar = cvPage($user, resumeFor($user, 'creative', settings: ['hidden' => ['skills', 'languages', 'certifications']])->id)->getContent();
    $noMain = cvPage($user, resumeFor($user, 'creative', settings: ['hidden' => ['summary', 'experiences', 'educations', 'projects']])->id)->getContent();

    expect($noSidebar)->not->toContain('<aside>')->not->toContain('class="columns"')->toContain('Senior product designer')
        ->and($noMain)->not->toContain('class="main"')->not->toContain('class="columns"')->toContain('Figma');
});
