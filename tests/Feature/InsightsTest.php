<?php

declare(strict_types=1);

use App\Insights\SearchStats;
use App\Models\Application;
use App\Models\CoverLetter;
use App\Models\User;

/** A sent application, moved through the given statuses, with an email back on the given day. */
function sentApplication(User $user, array $values, array $through = [], ?string $replyOn = null): Application
{
    $application = $user->applications()->create(['title' => 'Backend Developer', 'company' => 'Nordwind', 'status' => 'applied', 'applied_on' => '2026-11-02', ...$values]);
    $from = 'applied';
    foreach ($through as $to) {
        $application->log('status', ['from' => $from, 'to' => $to]);
        $from = $to;
    }
    if ($replyOn !== null) {
        $application->receivedEmails()->create(['message_id' => uniqid('m'), 'from_address' => 'jobs@example.com', 'from_name' => 'Nordwind', 'subject' => 'Your application', 'body' => '', 'matched_by' => 'address', 'received_at' => $replyOn.' 10:00']);
    }

    return $application;
}

function insightsLetter(User $user, string $tone): CoverLetter
{
    return $user->coverLetters()->forceCreate(['user_id' => $user->id, 'language' => 'en', 'tone' => $tone, 'length' => 'standard', 'recipient' => '', 'flags' => [], 'confirmed' => [], 'status' => 'ready']);
}

beforeEach(fn () => $this->travelTo('2026-11-29 12:00'));

it('counts replies, interviews and offers, and the time to the first reply', function (): void {
    $user = User::factory()->create();
    // Saved only: not sent, so left out.
    $user->applications()->create(['title' => 'Draft', 'status' => 'saved']);
    sentApplication($user, ['source' => 'LinkedIn']);
    sentApplication($user, ['source' => 'LinkedIn'], [], replyOn: '2026-11-05');
    // Interviewed, then rejected: still an interview.
    sentApplication($user, ['source' => 'StepStone', 'status' => 'rejected'], ['interviewing', 'rejected'], replyOn: '2026-11-10');
    sentApplication($user, ['source' => 'StepStone', 'status' => 'offer'], ['interviewing', 'offer']);
    // A recruiter wrote before the application: not a reply.
    sentApplication($user, ['source' => '', 'applied_on' => '2026-11-20'], [], replyOn: '2026-11-18');
    // A recruiter wrote before, and the employer replied 4 days after applying: the reply counts.
    $both = sentApplication($user, ['source' => 'XING'], [], replyOn: '2026-10-30');
    $both->receivedEmails()->create(['message_id' => uniqid('m'), 'from_address' => 'jobs@example.com', 'from_name' => 'Nordwind', 'subject' => 'Re: application', 'body' => '', 'matched_by' => 'address', 'received_at' => '2026-11-06 09:00']);

    $stats = SearchStats::for($user);

    expect($stats->applied())->toBe(6)
        ->and($stats->totals())->toBe(['label' => '', 'applied' => 6, 'responses' => 4, 'interviews' => 2, 'offers' => 1])
        // 3, 4 and 8 days: the median is 4.
        ->and($stats->daysToFirstReply())->toBe(['days' => 4, 'from' => 3]);
});

it('counts applications per week for the last 12 weeks', function (): void {
    $user = User::factory()->create();
    // Monday 23 Nov and Sunday 29 Nov are this week.
    foreach (['2026-11-23', '2026-11-29', '2026-11-16', '2026-09-07', '2026-08-31'] as $day) {
        sentApplication($user, ['applied_on' => $day]);
    }

    $weeks = SearchStats::for($user)->weeks();

    expect($weeks)->toHaveCount(12)
        ->and($weeks[0]['week']->toDateString())->toBe('2026-09-07')
        ->and($weeks[11]['week']->toDateString())->toBe('2026-11-23')
        ->and(array_column($weeks, 'applied'))->toBe([1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 2]);
});

it('compares sources, job titles, CVs and letter tones', function (): void {
    $user = User::factory()->create();
    $warm = insightsLetter($user, 'warm');
    sentApplication($user, ['source' => 'LinkedIn', 'title' => 'Backend Developer', 'cv_name' => 'CV en v2', 'cover_letter_id' => $warm->id], ['interviewing']);
    sentApplication($user, ['source' => 'linkedin ', 'title' => 'backend developer', 'cv_name' => 'CV en v2']);
    sentApplication($user, ['source' => 'StepStone', 'title' => 'PHP Developer', 'cv_name' => 'CV en v1', 'cover_letter_id' => insightsLetter($user, 'formal')->id], [], replyOn: '2026-11-04');
    sentApplication($user, ['source' => '', 'title' => 'PHP Developer']);

    $funnels = SearchStats::for($user)->funnels();

    expect($funnels['source'])->toBe([
        ['label' => 'LinkedIn', 'applied' => 2, 'responses' => 1, 'interviews' => 1, 'offers' => 0],
        ['label' => 'Not recorded', 'applied' => 1, 'responses' => 0, 'interviews' => 0, 'offers' => 0],
        ['label' => 'StepStone', 'applied' => 1, 'responses' => 1, 'interviews' => 0, 'offers' => 0],
    ])
        ->and(array_column($funnels['role'], 'applied', 'label'))->toBe(['Backend Developer' => 2, 'PHP Developer' => 2])
        ->and(array_column($funnels['cv'], 'applied', 'label'))->toBe(['CV en v2' => 2, 'CV en v1' => 1, 'Not recorded' => 1])
        ->and(array_column($funnels['tone'], 'responses', 'label'))->toBe(['No letter recorded' => 0, 'Formal' => 1, 'Warm' => 1]);
});

it('shows the page, with the rates, the weeks and the comparisons', function (): void {
    $user = User::factory()->create();
    sentApplication($user, ['source' => 'LinkedIn', 'applied_on' => '2026-11-23', 'status' => 'interviewing'], ['interviewing'], replyOn: '2026-11-25');
    sentApplication($user, ['source' => 'StepStone', 'applied_on' => '2026-11-24']);

    $this->actingAs($user)->get(route('insights'))->assertOk()
        ->assertSeeInOrder(['Insights', 'Applications sent', '2', 'Replies', '50%', '1 of 2', 'Interviews', '50%', 'Offers', '0%', 'Time to first reply', '2 days', 'from 1 reply'])
        ->assertSee('With few applications, one more reply changes a rate a lot.')
        ->assertSee('Week of 23 Nov: 2 applications')
        ->assertSeeInOrder(['By where you found the job', 'LinkedIn', 'StepStone', 'By job title', 'By CV sent', 'By letter tone']);
});

it('only uses the person\'s own applications, and says when there are none', function (): void {
    $other = User::factory()->create();
    sentApplication($other, ['source' => 'LinkedIn']);
    $user = User::factory()->create();

    expect(SearchStats::for($user)->applied())->toBe(0);
    $this->actingAs($user)->get(route('insights'))->assertOk()
        ->assertSee('No applications sent yet.')
        ->assertDontSee('LinkedIn');
    $this->get(route('dashboard'))->assertSee(route('insights'));
});
