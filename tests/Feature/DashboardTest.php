<?php

declare(strict_types=1);

use App\Models\Application;
use App\Models\User;

it('counts active applications, interviews this week, tasks due and offers in the stat row', function (): void {
    $user = User::factory()->create();
    foreach (['applied', 'applied', 'interviewing', 'offer', 'rejected', 'saved'] as $i => $status) {
        $application = Application::track($user, ['title' => "Role {$i}", 'company' => 'Nordwind Logistik']);
        if ($status !== 'saved') {
            $application->moveTo($status);
        }
    }
    $first = $user->applications()->first();
    $first->tasks()->create(['title' => 'Send the portfolio', 'due_on' => today()]);
    $first->interviews()->create(['starts_at' => today()->addDays(2)->setTime(10, 0), 'minutes' => 60]);
    Application::track(User::factory()->create(), ['title' => 'Someone else', 'company' => 'Elsewhere'])->moveTo('offer');

    $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

    preg_match_all('/<dt class="stat-label">([^<]+)<\/dt>\s*<dd class="stat-value" data-count-up>(\d+)<\/dd>/', $html, $tiles);
    expect(array_combine($tiles[1], $tiles[2]))->toBe([
        'Active applications' => '3',
        'Interviews this week' => '1',
        'Tasks due' => '1',
        'Offers' => '1',
    ]);
});

it('puts the next interview this week in its own card with a link to the application', function (): void {
    $user = User::factory()->create();
    $later = Application::track($user, ['title' => 'UX Researcher', 'company' => 'Hafenblick Studio']);
    $later->interviews()->create(['starts_at' => today()->addDays(5)->setTime(14, 0), 'minutes' => 60]);
    $sooner = Application::track($user, ['title' => 'Product Designer', 'company' => 'Nordwind Logistik']);
    $sooner->interviews()->create(['starts_at' => today()->addDay()->setTime(9, 30), 'minutes' => 45]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertSeeInOrder(['Next interview', today()->addDay()->translatedFormat('l, j M').', 09:30', 'Product Designer · Nordwind Logistik', route('applications.show', ['id' => $sooner->id])]);
});

it('leaves the next interview card out when nothing is booked this week', function (): void {
    $user = User::factory()->create();
    Application::track($user, ['title' => 'UX Researcher'])->interviews()->create(['starts_at' => today()->addDays(10)->setTime(10, 0), 'minutes' => 60]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('id="next-interview"', false);
});

it('skips an interview that already happened today, and leaves the card out when none is still to come', function (): void {
    $this->travelTo(today()->setTime(15, 0));
    $user = User::factory()->create();
    $morning = Application::track($user, ['title' => 'Product Designer', 'company' => 'Nordwind Logistik']);
    $morning->interviews()->create(['starts_at' => today()->setTime(9, 0), 'minutes' => 60]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('id="next-interview"', false);

    $later = Application::track($user, ['title' => 'UX Researcher', 'company' => 'Hafenblick Studio']);
    $later->interviews()->create(['starts_at' => today()->addDays(2)->setTime(11, 0), 'minutes' => 60]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertSeeInOrder(['id="next-interview"', 'UX Researcher · Hafenblick Studio', 'Your applications'], false);
});


