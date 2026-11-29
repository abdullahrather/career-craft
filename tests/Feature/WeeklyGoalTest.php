<?php

declare(strict_types=1);

use App\Insights\SearchStats;
use App\Livewire\Insights\Goal;
use App\Models\User;
use Livewire\Livewire;

/** Sends one application on each of the given days. */
function sentOn(User $user, array $days): void
{
    foreach ($days as $day) {
        $user->applications()->create(['title' => 'Backend Developer', 'status' => 'applied', 'applied_on' => $day]);
    }
}

// A Wednesday: this week started on Monday 23 Nov.
beforeEach(fn () => $this->travelTo('2026-11-25 12:00'));

it('counts weeks in a row that reached the goal, without this week breaking it early', function (): void {
    $user = User::factory()->create();
    sentOn($user, [
        '2026-10-26', '2026-10-30',               // reached
        '2026-11-02', '2026-11-03', '2026-11-08', // reached (Sunday is still that week)
        '2026-11-10',                             // missed
        '2026-11-16', '2026-11-20',               // reached
        '2026-11-24',                             // this week, so far
    ]);

    expect(SearchStats::for($user)->streaks(2))->toBe(['current' => 1, 'best' => 2])
        ->and(SearchStats::for($user)->thisWeek())->toBe(1);

    sentOn($user, ['2026-11-25']);
    expect(SearchStats::for($user)->streaks(2))->toBe(['current' => 2, 'best' => 2])
        ->and(SearchStats::for($user)->streaks(1))->toBe(['current' => 5, 'best' => 5]);
});

it('has no streak when last week missed and this week has not reached the goal yet', function (): void {
    $user = User::factory()->create();
    sentOn($user, ['2026-11-09', '2026-11-10', '2026-11-24']);

    expect(SearchStats::for($user)->streaks(2))->toBe(['current' => 0, 'best' => 1])
        ->and(SearchStats::for(User::factory()->create())->streaks(2))->toBe(['current' => 0, 'best' => 0]);
});

it('saves a goal and shows the week and the streaks', function (): void {
    $user = User::factory()->create();
    sentOn($user, ['2026-11-16', '2026-11-17', '2026-11-23']);

    $this->actingAs($user)->get(route('insights'))->assertOk()->assertSee('Weekly goal')->assertSee('Set how many applications you want to send each week');
    Livewire::actingAs($user)->test(Goal::class)
        ->set('goal', ' 2 ')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Goal saved.')
        ->assertSeeInOrder(['1 of 2', 'applications this week', '1 more to go.', 'Current streak', '1 week', 'Best streak', '1 week']);
    expect($user->refresh()->weekly_goal)->toBe(2);

    Livewire::actingAs($user)->test(Goal::class)->assertSet('goal', '2')->set('goal', '')->call('save')->assertSee('Goal removed.')->assertDontSee('Current streak');
    expect($user->refresh()->weekly_goal)->toBeNull();
});

it('says when the goal is reached', function (): void {
    $user = User::factory()->create();
    $user->forceFill(['weekly_goal' => 1])->save();
    sentOn($user, ['2026-11-23', '2026-11-24']);

    Livewire::actingAs($user)->test(Goal::class)->assertSee(['2 of 1', 'Goal reached.']);
});

it('turns down a goal that is not a whole number from 1 to 50', function (string $goal): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(Goal::class)->set('goal', $goal)->call('save')->assertHasErrors('goal');
    expect($user->refresh()->weekly_goal)->toBeNull();
})->with(['0', '51', 'many', '2.5']);
