<?php

declare(strict_types=1);

use App\Insights\SearchStats;
use App\Livewire\Resumes\Editor;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use Livewire\Livewire;

/** A saved version of a CV. */
function resultVersion(Resume $resume, int $number): ResumeVersion
{
    return $resume->versions()->create(['number' => $number, 'name' => $resume->name, 'language' => 'en', 'template' => 'modern', 'pdf_path' => "v{$number}.pdf", 'docx_path' => "v{$number}.docx", 'text' => "Version {$number}", 'pages' => 1, 'checked' => 0, 'missing' => []]);
}

/** Sent applications with the version: as many as $replies got an email back, the rest none. */
function sentWith(User $user, ?ResumeVersion $version, string $name, int $sent, int $replies, int $interviews = 0): void
{
    for ($index = 0; $index < $sent; $index++) {
        $application = $user->applications()->create([
            'title' => 'Backend Developer', 'status' => $index < $interviews ? 'interviewing' : 'applied', 'applied_on' => '2026-11-02',
            'resume_version_id' => $version?->id, 'cv_name' => $name,
        ]);
        if ($index < $replies) {
            $application->receivedEmails()->create(['message_id' => uniqid('m'), 'from_address' => 'jobs@example.com', 'from_name' => 'Nordwind', 'subject' => 'Re', 'body' => '', 'matched_by' => 'address', 'received_at' => '2026-11-04 10:00']);
        }
    }
}

beforeEach(function (): void {
    $this->travelTo('2026-11-29 12:00');
    $this->user = User::factory()->create();
    $this->resume = $this->user->resumes()->create(['name' => 'CV en', 'language' => 'en', 'template' => 'modern', 'settings' => []]);
});

it('ranks the versions sent often enough by reply rate, and marks the one ahead', function (): void {
    [$one, $two, $three] = [resultVersion($this->resume, 1), resultVersion($this->resume, 2), resultVersion($this->resume, 3)];
    sentWith($this->user, $one, 'CV en, version 1', sent: 3, replies: 1);
    sentWith($this->user, $two, 'CV en, version 2', sent: 4, replies: 3, interviews: 1);
    // Sent twice, both replied: a perfect rate, but too few to rank.
    sentWith($this->user, $three, 'CV en, version 3', sent: 2, replies: 2);
    // A version deleted since: grouped by its name.
    sentWith($this->user, null, 'Old CV, version 1', sent: 3, replies: 0);
    // Not recorded: left out.
    $this->user->applications()->create(['title' => 'Other', 'status' => 'applied', 'applied_on' => '2026-11-02']);

    $rows = SearchStats::for($this->user)->cvVersions();

    expect(array_column($rows, 'label'))->toBe(['CV en, version 2', 'CV en, version 1', 'Old CV, version 1', 'CV en, version 3'])
        ->and(array_column($rows, 'best'))->toBe([true, false, false, false])
        ->and(array_column($rows, 'ranked'))->toBe([true, true, true, false])
        ->and(array_column($rows, 'version'))->toBe([$two->id, $one->id, null, $three->id])
        ->and($rows[0])->toMatchArray(['applied' => 4, 'responses' => 3, 'interviews' => 1, 'offers' => 0]);

    $this->actingAs($this->user)->get(route('insights'))->assertOk()
        ->assertSeeInOrder(['CV versions', 'CV en, version 2', 'Best so far', 'CV en, version 1', 'Old CV, version 1', 'CV en, version 3', 'Too few to rank'])
        ->assertSee(route('resumes.compare', ['a' => $one->id, 'b' => $two->id]))
        ->assertSee('Compare CV en, version 2 with CV en, version 1')
        ->assertDontSee('Compare CV en, version 2 with Old CV')
        ->assertDontSee('Compare CV en, version 2 with CV en, version 3');
});

it("doesn't mark a best version when the top two are level or only one is ranked", function (): void {
    [$one, $two] = [resultVersion($this->resume, 1), resultVersion($this->resume, 2)];
    sentWith($this->user, $one, 'CV en, version 1', sent: 3, replies: 1);
    sentWith($this->user, $two, 'CV en, version 2', sent: 6, replies: 2);

    expect(array_column(SearchStats::for($this->user)->cvVersions(), 'best'))->toBe([false, false]);

    $other = User::factory()->create();
    $resume = $other->resumes()->create(['name' => 'CV de', 'language' => 'de', 'template' => 'modern', 'settings' => []]);
    sentWith($other, resultVersion($resume, 1), 'CV de, version 1', sent: 5, replies: 4);
    sentWith($other, resultVersion($resume, 2), 'CV de, version 2', sent: 1, replies: 0);
    expect(array_column(SearchStats::for($other)->cvVersions(), 'best'))->toBe([false, false]);
    $this->actingAs($other)->get(route('insights'))->assertDontSee('Best so far')->assertDontSee('What changed');
});

it('says when no CV was recorded', function (): void {
    $this->user->applications()->create(['title' => 'Other', 'status' => 'applied', 'applied_on' => '2026-11-02']);

    $this->actingAs($this->user)->get(route('insights'))->assertSee('No CV recorded yet.');
});

it('shows each version\'s results in the CV editor', function (): void {
    [$one, $two] = [resultVersion($this->resume, 1), resultVersion($this->resume, 2)];
    sentWith($this->user, $two, 'CV en, version 2', sent: 4, replies: 3, interviews: 1);
    // Another person's applications don't count.
    sentWith(User::factory()->create(), $one, 'CV en, version 1', sent: 2, replies: 2);

    expect(SearchStats::for($this->user)->byVersion())->toBe([$two->id => ['label' => '', 'applied' => 4, 'responses' => 3, 'interviews' => 1, 'offers' => 0]]);
    Livewire::actingAs($this->user)->test(Editor::class, ['resumeId' => $this->resume->id])
        ->assertSeeInOrder(['Version 2', 'Sent with 4 applications', '3 replies', '1 interview', 'Version 1', 'Not recorded as sent yet.']);
});
