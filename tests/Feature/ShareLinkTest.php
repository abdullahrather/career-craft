<?php

declare(strict_types=1);

use App\Livewire\Resumes\ShareLinks;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\ShareLink;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(fn () => Storage::fake('local'));

/** A saved CV version with its PDF stored. */
function sharedCv(User $user, int $number = 1, ?Resume $resume = null): ResumeVersion
{
    $resume ??= $user->resumes()->create(['name' => 'CV en', 'language' => 'en', 'template' => 'modern', 'settings' => []]);
    $version = $resume->versions()->create(['number' => $number, 'name' => 'CV en', 'language' => 'en', 'template' => 'modern', 'pdf_path' => "resume-versions/{$resume->id}/{$number}.pdf", 'docx_path' => "resume-versions/{$resume->id}/{$number}.docx", 'text' => '', 'pages' => 1, 'checked' => 0, 'missing' => []]);
    Storage::disk('local')->put($version->pdf_path, "%PDF-1.7 v{$number}");

    return $version;
}

describe('Making share links', function (): void {
    it('makes a link to the newest version for the person named, and lists it', function (): void {
        $user = User::factory()->create(['name' => 'Jonas Keller']);
        $first = sharedCv($user);
        $second = sharedCv($user, 2, $first->resume);

        $this->actingAs($user)->get(route('resumes.edit', $first->resume_id))->assertOk()->assertSee('Share links');
        Livewire::actingAs($user)->test(ShareLinks::class, ['resumeId' => $first->resume_id])
            ->assertSet('versionId', (string) $second->id)
            ->set('label', '  Recruiter at Nordwind  ')
            ->call('create')
            ->assertHasNoErrors()
            ->assertSet('label', '')
            ->assertSee(['Recruiter at Nordwind', 'Version 2', 'Not opened yet']);

        $link = ShareLink::query()->sole();
        expect($link->resume_version_id)->toBe($second->id)
            ->and($link->label)->toBe('Recruiter at Nordwind')
            ->and($link->token)->toMatch('/^[A-Za-z0-9]{32}$/');
        Livewire::actingAs($user)->test(ShareLinks::class, ['resumeId' => $first->resume_id])->assertSee(route('share-links.show', $link->token));
    });

    it('picks a version saved after the page opened', function (): void {
        $user = User::factory()->create();
        $first = sharedCv($user);
        $component = Livewire::actingAs($user)->test(ShareLinks::class, ['resumeId' => $first->resume_id])->assertSet('versionId', (string) $first->id);

        $second = sharedCv($user, 2, $first->resume);
        $component->dispatch('version-saved')->assertSet('versionId', (string) $second->id);
    });

    it('needs a name, and only takes versions of this CV', function (): void {
        $user = User::factory()->create();
        $mine = sharedCv($user);
        $other = sharedCv($user);
        $theirs = sharedCv(User::factory()->create());

        $component = Livewire::actingAs($user)->test(ShareLinks::class, ['resumeId' => $mine->resume_id]);
        $component->set('label', ' ')->call('create')->assertHasErrors(['label' => 'required']);
        foreach ([$other, $theirs] as $version) {
            $component->set('label', 'Recruiter')->set('versionId', (string) $version->id)->call('create')->assertHasErrors(['versionId']);
        }
        expect(ShareLink::query()->count())->toBe(0);
    });

    it('says to save a version first when there is none', function (): void {
        $user = User::factory()->create();
        $resume = $user->resumes()->create(['name' => 'CV en', 'language' => 'en', 'template' => 'modern', 'settings' => []]);

        Livewire::actingAs($user)->test(ShareLinks::class, ['resumeId' => $resume->id])
            ->assertSee('Save a version first, then share it here.')
            ->assertDontSee('Make a link');
    });

    it("deletes a link, but not another person's", function (): void {
        $user = User::factory()->create();
        $mine = ShareLink::makeFor(sharedCv($user), 'Hannah Vogt');
        $theirs = ShareLink::makeFor(sharedCv(User::factory()->create()), 'Someone');

        Livewire::actingAs($user)->test(ShareLinks::class, ['resumeId' => $mine->resumeVersion->resume_id])
            ->call('delete', $theirs->id)
            ->call('delete', $mine->id)
            ->assertDontSee('Hannah Vogt');

        expect(ShareLink::query()->pluck('id')->all())->toBe([$theirs->id]);
        $this->get(route('share-links.show', $mine->token))->assertNotFound();
    });

    it('goes with its CV when the CV is deleted', function (): void {
        $user = User::factory()->create();
        $version = sharedCv($user);
        ShareLink::makeFor($version, 'Recruiter');

        $version->resume->delete();

        expect(ShareLink::query()->count())->toBe(0);
    });
});

describe('Opening a share link', function (): void {
    it('shows the CV in the browser and counts each open', function (): void {
        $link = ShareLink::makeFor(sharedCv(User::factory()->create(['name' => 'Jonas Keller'])), 'Recruiter at Nordwind');

        $this->travelTo('2026-12-01 09:30');
        $response = $this->get(route('share-links.show', $link->token))->assertOk();
        expect($response->streamedContent())->toBe('%PDF-1.7 v1')
            ->and($response->headers->get('Content-Disposition'))->toStartWith('inline')->toContain('jonas-keller-CV-v1.pdf')
            ->and($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private')
            ->and($response->headers->get('X-Robots-Tag'))->toBe('noindex');
        $this->travelTo('2026-12-02 14:05');
        $this->get(route('share-links.show', $link->token))->assertOk();

        $link->refresh();
        expect($link->views)->toBe(2)->and($link->last_viewed_at?->format('Y-m-d H:i'))->toBe('2026-12-02 14:05');
        Livewire::actingAs($link->resumeVersion->resume->user)->test(ShareLinks::class, ['resumeId' => $link->resumeVersion->resume_id])
            ->assertSee(['Opened twice', 'last on 2 Dec 2026, 14:05']);
    });

    it("doesn't count the owner's own opens or a link check", function (): void {
        $owner = User::factory()->create();
        $link = ShareLink::makeFor(sharedCv($owner), 'Recruiter');

        $this->actingAs($owner)->get(route('share-links.show', $link->token))->assertOk();
        auth()->logout();
        $this->call('HEAD', route('share-links.show', $link->token))->assertOk();
        expect($link->refresh()->views)->toBe(0)->and($link->last_viewed_at)->toBeNull();

        // Someone else signed in is a visitor like any other.
        $this->actingAs(User::factory()->create())->get(route('share-links.show', $link->token))->assertOk();
        expect($link->refresh()->views)->toBe(1);
    });

    it("isn't found with a wrong token or a missing file", function (): void {
        $link = ShareLink::makeFor(sharedCv(User::factory()->create()), 'Recruiter');

        $this->get('/cv/'.str_repeat('a', 32))->assertNotFound();
        $this->get('/cv/short')->assertNotFound();
        Storage::disk('local')->delete($link->resumeVersion->pdf_path);
        $this->get(route('share-links.show', $link->token))->assertNotFound();
        expect($link->refresh()->views)->toBe(0);
    });
});
