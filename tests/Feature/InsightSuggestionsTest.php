<?php

declare(strict_types=1);

use App\Insights\SearchStats;
use App\Models\ResumeVersion;
use App\Models\User;

/**
 * Sent applications: $replied of them got an email back. Each can carry a letter of the
 * given words and tone, a source, and a CV version.
 */
function suggestionApps(User $user, int $sent, int $replied, array $values = [], ?int $words = null, string $tone = 'formal', ?ResumeVersion $version = null): void
{
    for ($index = 0; $index < $sent; $index++) {
        $letter = $words === null ? null : $user->coverLetters()->forceCreate([
            'user_id' => $user->id, 'language' => 'en', 'tone' => $tone, 'length' => 'standard', 'recipient' => '',
            'body' => trim(str_repeat('word ', $words)), 'flags' => [], 'confirmed' => [], 'status' => 'ready',
        ]);
        $application = $user->applications()->create([
            'title' => 'Backend Developer', 'status' => 'applied', 'applied_on' => '2026-11-02',
            'cover_letter_id' => $letter?->id, 'resume_version_id' => $version?->id,
            'cv_name' => $version !== null ? "{$version->name}, version {$version->number}" : null, ...$values,
        ]);
        if ($index < $replied) {
            $application->receivedEmails()->create(['message_id' => uniqid('m'), 'from_address' => 'jobs@example.com', 'from_name' => 'Nordwind', 'subject' => 'Re', 'body' => '', 'matched_by' => 'address', 'received_at' => '2026-11-04 10:00']);
        }
    }
}

function suggestionVersion(User $user, int $number, ?int $jobPostId = null): ResumeVersion
{
    $resume = $user->resumes()->create(['name' => "CV {$number}", 'language' => 'en', 'template' => 'modern', 'settings' => []]);
    if ($jobPostId !== null) {
        $resume->forceFill(['job_post_id' => $jobPostId])->save();
    }

    return $resume->versions()->create(['number' => $number, 'name' => $resume->name, 'language' => 'en', 'template' => 'modern', 'pdf_path' => "v{$number}.pdf", 'docx_path' => "v{$number}.docx", 'text' => '', 'pages' => 1, 'checked' => 0, 'missing' => []]);
}

beforeEach(function (): void {
    $this->travelTo('2026-11-29 12:00');
    $this->user = User::factory()->create();
});

it('says when short letters got more replies, with the numbers behind it', function (): void {
    suggestionApps($this->user, sent: 4, replied: 3, words: 180);
    suggestionApps($this->user, sent: 4, replied: 1, words: 320);

    expect(SearchStats::for($this->user)->suggestions()->all())->toBe([[
        'text' => 'Letters under 250 words got 3 times the replies of longer letters.',
        'detail' => '75% of 4 got a reply, against 25% of 4.',
    ]]);
});

it('says when the longer letters did better', function (): void {
    suggestionApps($this->user, sent: 3, replied: 1, words: 249);
    suggestionApps($this->user, sent: 3, replied: 3, words: 250);

    expect(SearchStats::for($this->user)->suggestions()->all()[0]['text'])->toBe('Letters of 250 words or more got 3 times the replies of shorter letters.');
});

it('rounds the multiple down, so the headline never says more than the numbers', function (int $shortReplied, int $longReplied, string $text): void {
    suggestionApps($this->user, sent: 10, replied: $shortReplied, words: 100);
    suggestionApps($this->user, sent: 10, replied: $longReplied, words: 400);

    expect(SearchStats::for($this->user)->suggestions()->all()[0]['text'])->toBe($text);
})->with([
    '2.5 times' => [5, 2, 'Letters under 250 words got twice the replies of longer letters.'],
    'exactly twice' => [8, 4, 'Letters under 250 words got twice the replies of longer letters.'],
    'just under twice' => [9, 5, 'Letters under 250 words got more replies than longer letters.'],
    'exactly 6 times' => [6, 1, 'Letters under 250 words got 6 times the replies of longer letters.'],
]);

it('stays quiet about small groups and small differences', function (int $shortSent, int $shortReplied, int $longSent, int $longReplied): void {
    suggestionApps($this->user, sent: $shortSent, replied: $shortReplied, words: 100);
    suggestionApps($this->user, sent: $longSent, replied: $longReplied, words: 400);

    expect(SearchStats::for($this->user)->suggestions()->all())->toBe([]);
})->with([
    'a group under 3' => [2, 2, 5, 0],
    'level' => [3, 2, 3, 2],
    'under 15 points apart' => [10, 4, 10, 3],
    'under 1.5 times' => [10, 9, 10, 7],
]);

it('compares tailored CVs with general ones', function (): void {
    $post = $this->user->jobPosts()->forceCreate(['user_id' => $this->user->id, 'title' => 'Backend Developer', 'company' => 'Nordwind', 'status' => 'ready']);
    suggestionApps($this->user, sent: 3, replied: 0, version: suggestionVersion($this->user, 1, $post->id));
    suggestionApps($this->user, sent: 3, replied: 2, version: suggestionVersion($this->user, 2));

    expect(array_column(SearchStats::for($this->user)->suggestions()->all(), 'text'))->toContain('General CVs got replies, and tailored CVs none.');
});

it('still counts a CV as tailored after its job post is deleted', function (): void {
    $post = $this->user->jobPosts()->forceCreate(['user_id' => $this->user->id, 'title' => 'Backend Developer', 'company' => 'Nordwind', 'status' => 'ready']);
    $tailored = suggestionVersion($this->user, 1, $post->id);
    $tailored->resume->changes()->create(['position' => 1, 'original' => 'Built APIs', 'suggestion' => 'Built REST APIs in Laravel', 'flags' => [], 'status' => 'ready']);
    $post->delete();
    expect($tailored->resume->refresh()->job_post_id)->toBeNull();

    suggestionApps($this->user, sent: 3, replied: 3, version: $tailored);
    suggestionApps($this->user, sent: 3, replied: 1, version: suggestionVersion($this->user, 2));

    expect(array_column(SearchStats::for($this->user)->suggestions()->all(), 'text'))->toContain('CVs tailored to the job got 3 times the replies of general CVs.');
});

it('names the source that works best against the others', function (): void {
    // No source recorded: left out of the comparison.
    suggestionApps($this->user, sent: 5, replied: 0);
    suggestionApps($this->user, sent: 3, replied: 0, values: ['source' => 'XING']);
    suggestionApps($this->user, sent: 3, replied: 1, values: ['source' => 'StepStone']);
    // Added last, so the comparison can't rely on the order applications come in.
    suggestionApps($this->user, sent: 3, replied: 3, values: ['source' => 'LinkedIn']);

    expect(SearchStats::for($this->user)->suggestions()->all())->toBe([[
        'text' => 'Jobs found on LinkedIn got 6 times the replies of jobs from other sources.',
        'detail' => '100% of 3 got a reply, against 17% of 6.',
    ]]);
});

it('names the letter tone and the CV version that did best', function (): void {
    suggestionApps($this->user, sent: 3, replied: 3, words: 200, tone: 'warm', version: $two = suggestionVersion($this->user, 2));
    suggestionApps($this->user, sent: 3, replied: 1, words: 200, tone: 'formal', version: suggestionVersion($this->user, 1));

    $texts = array_column(SearchStats::for($this->user)->suggestions()->all(), 'text');

    expect($texts)->toContain('Warm letters got 3 times the replies of letters in other tones.')
        ->and($texts)->toContain("Your CV “{$two->name}, version 2” got 3 times the replies of the next best, “CV 1, version 1”.");
});

it('puts the clearest difference first, and shows the suggestions on the page', function (): void {
    suggestionApps($this->user, sent: 3, replied: 3, values: ['source' => 'LinkedIn'], words: 100);
    suggestionApps($this->user, sent: 3, replied: 0, values: ['source' => 'StepStone'], words: 100);
    suggestionApps($this->user, sent: 3, replied: 1, values: ['source' => 'StepStone'], words: 400);

    // LinkedIn is 83 points ahead; short letters only 17.
    expect(SearchStats::for($this->user)->suggestions()->all())->toBe([
        ['text' => 'Jobs found on LinkedIn got 6 times the replies of jobs from other sources.', 'detail' => '100% of 3 got a reply, against 17% of 6.'],
        ['text' => 'Letters under 250 words got more replies than longer letters.', 'detail' => '50% of 6 got a reply, against 33% of 3.'],
    ]);

    $this->actingAs($this->user)->get(route('insights'))->assertOk()
        ->assertSeeInOrder(["What's working", 'Jobs found on LinkedIn got 6 times', 'Letters under 250 words got more replies', "A pattern isn't proof"], false);
});

it('says there is no clear pattern yet', function (): void {
    suggestionApps($this->user, sent: 2, replied: 1);

    $this->actingAs($this->user)->get(route('insights'))->assertOk()->assertSee('No clear pattern yet.');
});
