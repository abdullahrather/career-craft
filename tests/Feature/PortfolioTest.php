<?php

declare(strict_types=1);

use App\Livewire\Portfolio\Editor;
use App\Models\Portfolio;
use App\Models\ResumeVersion;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(fn () => Storage::fake('local'));

/** A saved CV version with its PDF stored. */
function portfolioCv(User $user, string $name = 'CV en'): ResumeVersion
{
    $resume = $user->resumes()->create(['name' => $name, 'language' => 'en', 'template' => 'modern', 'settings' => []]);
    $version = $resume->versions()->create(['number' => 1, 'name' => $name, 'language' => 'en', 'template' => 'modern', 'pdf_path' => "resumes/{$resume->id}/v1.pdf", 'docx_path' => "resumes/{$resume->id}/v1.docx", 'text' => '', 'pages' => 1, 'checked' => 0, 'missing' => []]);
    Storage::disk('local')->put($version->pdf_path, '%PDF-1.7 cv');

    return $version;
}

/** A person with a filled profile and a published page. */
function portfolioOwner(array $portfolio = []): User
{
    $user = User::factory()->create(['name' => 'Jonas Keller']);
    $profile = $user->careerProfile();
    $profile->update(['headline' => 'Backend developer', 'summary' => "Laravel developer.\nI build APIs.", 'email' => 'jonas@example.com', 'phone' => '+49 40 1234567', 'city' => 'Hamburg', 'country' => 'DE', 'salary_expectation' => 72000, 'notice_period' => 'Drei Monate']);
    $profile->forceFill(['photo_path' => 'photos/jonas.jpg'])->save();
    Storage::disk('local')->put('photos/jonas.jpg', 'jpeg');
    $profile->experiences()->create(['title' => 'Developer', 'employer' => 'Nordlicht Software', 'city' => 'Hamburg', 'starts_on' => '2021-03-01', 'achievements' => ['Built REST APIs for 40 partners']]);
    $profile->projects()->create(['name' => 'Route planner', 'url' => 'https://example.com/routes', 'description' => 'Plans <b>delivery</b> routes.']);
    $profile->projects()->create(['name' => 'Odd link', 'url' => 'javascript:alert(1)']);
    $profile->educations()->create(['institution' => 'Universität Hamburg', 'degree' => 'B.Sc.', 'field' => 'Informatik', 'starts_on' => '2016-10-01', 'ends_on' => '2020-09-30', 'grade' => '1,7']);
    $profile->skills()->create(['name' => 'Laravel']);
    $profile->languages()->create(['name' => 'German', 'level' => 'native']);
    $profile->certifications()->create(['name' => 'AWS Developer', 'issuer' => 'AWS']);
    $profile->links()->create(['label' => 'GitHub', 'url' => 'https://github.com/jonas-keller']);
    $user->portfolio()->create(['slug' => 'jonas-keller', 'published' => true, 'hidden_sections' => Portfolio::HIDDEN_AT_FIRST, ...$portfolio]);

    return $user;
}

describe('Setting up the portfolio', function (): void {
    it('suggests a free address from the name, and saves the page', function (): void {
        portfolioOwner();
        $user = User::factory()->create(['name' => 'Jonas Keller']);
        $cv = portfolioCv($user);

        $this->actingAs($user)->get(route('portfolio'))->assertOk()->assertSee(['Portfolio', url('/p').'/']);
        Livewire::actingAs($user)->test(Editor::class)
            ->assertSet('slug', 'jonas-keller-2')
            ->assertSet('published', false)
            ->assertSet('shown', array_values(array_diff(Portfolio::SECTIONS, ['phone'])))
            ->set('slug', ' Jonas-K ')
            ->set('shown', ['summary', 'experience'])
            ->set('cvVersion', (string) $cv->id)
            ->set('published', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee(['Saved. Your page is public.', route('portfolio.show', ['slug' => 'jonas-k'])]);

        expect($user->portfolio()->first()->only(['slug', 'published', 'hidden_sections', 'resume_version_id']))->toBe([
            'slug' => 'jonas-k', 'published' => true, 'hidden_sections' => ['photo', 'email', 'phone', 'projects', 'education', 'skills', 'languages', 'certifications', 'links'], 'resume_version_id' => $cv->id,
        ]);
    });

    it('turns down a malformed or taken address and someone else\'s CV', function (): void {
        $owner = portfolioOwner();
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Editor::class)
            ->set('slug', 'jonas--keller')->call('save')->assertHasErrors(['slug' => 'regex'])
            ->set('slug', 'jo')->call('save')->assertHasErrors(['slug' => 'min'])
            ->set('slug', 'jonas-keller')->call('save')->assertHasErrors(['slug' => 'unique'])
            ->assertSee('This address is taken. Try another one.')
            ->set('slug', 'jonas')->set('cvVersion', (string) portfolioCv($owner)->id)->call('save')->assertHasErrors('cvVersion');
        expect($user->portfolio()->exists())->toBeFalse();

        Livewire::actingAs($owner)->test(Editor::class)->set('published', false)->call('save')->assertHasNoErrors();
        expect($owner->portfolio->fresh()->slug)->toBe('jonas-keller');
    });

    it('saves a theme, and the page wears it', function (): void {
        $user = portfolioOwner();

        Livewire::actingAs($user)->test(Editor::class)
            ->assertSet('theme', 'clean')
            ->assertSee(['Theme', 'Clean', 'Bold', 'Minimal'])
            ->set('theme', 'gaudy')->call('save')->assertHasErrors('theme')
            ->set('theme', 'bold')->call('save')->assertHasNoErrors();

        expect($user->portfolio()->first()->theme)->toBe('bold');
        $this->get('/p/jonas-keller')->assertSee('<body class="portfolio-bold ', escape: false);
    });
});

describe('Before publishing', function (): void {
    it('lets the owner preview the page, its photo and CV, and no one else', function (): void {
        $user = portfolioOwner(['published' => false]);
        $user->portfolio->update(['resume_version_id' => portfolioCv($user)->id]);

        Livewire::actingAs($user)->test(Editor::class)->assertSee(['Preview your page', route('portfolio.show', ['slug' => 'jonas-keller'])]);
        $this->actingAs($user)->get('/p/jonas-keller')->assertOk()
            ->assertSee(['Only you can see this page until you publish it.', '<meta name="robots" content="noindex">', 'Jonas Keller'], escape: false);
        // Only the owner's browser may keep the photo before publishing.
        expect($this->actingAs($user)->get('/p/jonas-keller/photo')->assertOk()->headers->get('Cache-Control'))->toContain('private')->toContain('no-cache');
        $this->actingAs($user)->get('/p/jonas-keller/cv.pdf')->assertOk();

        $this->actingAs(User::factory()->create())->get('/p/jonas-keller')->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/p/jonas-keller/photo')->assertNotFound();
    });
});

describe('The public page', function (): void {
    it('shows the profile to anyone, without the phone number or application details', function (): void {
        portfolioOwner(['resume_version_id' => null]);

        $this->get('/p/jonas-keller')->assertOk()
            ->assertSeeInOrder(['Jonas Keller', 'Backend developer', 'Hamburg, Germany', 'jonas@example.com', 'About me', 'Laravel developer.<br />', 'Experience', 'Developer', 'Mar 2021 – Present', 'Nordlicht Software, Hamburg', 'Built REST APIs for 40 partners', 'Projects', 'https://example.com/routes', 'Route planner', 'Plans &lt;b&gt;delivery&lt;/b&gt; routes.', 'Odd link', 'Education', 'B.Sc., Informatik', 'Grade: 1,7', 'Skills', 'Laravel', 'Languages', 'German (Native speaker)', 'Certificates', 'AWS Developer', 'Links', 'https://github.com/jonas-keller', 'GitHub'], escape: false)
            ->assertSee(route('portfolio.photo', ['slug' => 'jonas-keller', 'v' => substr(md5('photos/jonas.jpg'), 0, 8)]))
            ->assertDontSee(['+49 40 1234567', '72000', '72.000', 'Drei Monate', 'javascript:alert', 'Download CV (PDF)']);
    });

    it('leaves off the hidden sections, and their photo', function (): void {
        portfolioOwner(['hidden_sections' => ['photo', 'experience', 'links']]);

        $this->get('/p/jonas-keller')->assertOk()
            ->assertSee(['+49 40 1234567', 'Projects'])
            ->assertDontSee(['Nordlicht Software', 'github.com/jonas-keller', '/p/jonas-keller/photo']);
        $this->get('/p/jonas-keller/photo')->assertNotFound();
    });

    it('gives the photo and the chosen CV, and nothing for a page that isn\'t published', function (): void {
        $user = portfolioOwner();
        $cv = portfolioCv($user);
        $user->portfolio->update(['resume_version_id' => $cv->id]);

        $this->get('/p/jonas-keller')->assertSee(['Download CV (PDF)', route('portfolio.cv', ['slug' => 'jonas-keller'])]);
        // Browsers check back every time, so taking the page down takes the photo down at once.
        expect($this->get('/p/jonas-keller/photo')->assertOk()->headers->get('Cache-Control'))->toContain('no-cache')->not->toContain('max-age');
        expect($this->get('/p/jonas-keller/cv.pdf')->assertOk()->assertDownload('jonas-keller-CV-v1.pdf')->streamedContent())->toBe('%PDF-1.7 cv');

        $cv->delete();
        $this->get('/p/jonas-keller/cv.pdf')->assertNotFound();
        $this->get('/p/jonas-keller')->assertDontSee('Download CV (PDF)');

        $user->portfolio->update(['published' => false]);
        $this->get('/p/jonas-keller')->assertNotFound();
        $this->get('/p/jonas-keller/photo')->assertNotFound();
        $this->get('/p/nobody')->assertNotFound();
    });
});
