<?php

declare(strict_types=1);

use App\Admin\Access;
use App\Admin\Flags;
use App\Filament\Pages\FeatureFlags;
use App\Livewire\Discover\Index as Discover;
use App\Models\AuditLog;
use App\Models\JobListing;
use App\Models\Portfolio;
use App\Models\User;
use App\Notifications\JobAlert;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

/** Switches a part of the app straight away, as the admin page does. */
function switchFeature(string $feature, string $state): void
{
    Flags::set($feature, $state);
}

/** Someone on the team, with the given role. */
function teamMember(string $role = Access::SUPPORT): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

describe('A part of the app that can be switched off', function (): void {
    it('is on for everyone until switched', function (): void {
        $user = candidate();

        foreach (array_keys(Flags::features()) as $feature) {
            expect(Flags::allows($feature, $user))->toBeTrue()
                ->and(Flags::allows($feature, null))->toBeTrue();
        }
        $this->actingAs($user)->get(route('dashboard'))->assertSee('Find jobs')->assertSee('Apply queue')->assertSee('Insights')->assertSee('Portfolio');
    });

    it('answers "not found" and leaves the menu when switched off, for the team too', function (string $feature, string $route, string $menu): void {
        switchFeature($feature, Flags::NOBODY);

        $this->actingAs(candidate())->get(route($route))->assertNotFound();
        $this->get(route('dashboard'))->assertDontSee($menu);
        $this->actingAs(teamMember(Access::ADMIN))->get(route($route))->assertNotFound();
    })->with([
        'job search' => [Flags::DISCOVER, 'discover', 'Find jobs'],
        'apply queue' => [Flags::APPLY_QUEUE, 'apply-queue', 'Apply queue'],
        'insights' => [Flags::INSIGHTS, 'insights', 'Insights'],
        'portfolio' => [Flags::PORTFOLIO, 'portfolio', 'Portfolio'],
    ]);

    it('lets only the team in while "team only"', function (): void {
        switchFeature(Flags::INSIGHTS, Flags::TEAM);

        $this->actingAs(candidate())->get(route('insights'))->assertNotFound();
        $this->actingAs(teamMember())->get(route('insights'))->assertOk();
    });

    it('closes public portfolio pages to visitors', function (): void {
        $owner = candidate();
        $owner->portfolio()->create(['slug' => 'lena-brandt', 'published' => true, 'hidden_sections' => Portfolio::HIDDEN_AT_FIRST]);
        $this->get('/p/lena-brandt')->assertOk();

        switchFeature(Flags::PORTFOLIO, Flags::TEAM);

        $this->get('/p/lena-brandt')->assertNotFound();
    });

    it('closes interview prep, and hides the way to it on an application', function (): void {
        $user = candidate();
        $application = $user->applications()->create(['title' => 'Product Designer', 'company' => 'Nordwind Logistik', 'status' => 'applied']);
        $this->actingAs($user)->get(route('applications.show', $application->id))->assertSee('Practise for the interview');

        switchFeature(Flags::INTERVIEW_PREP, Flags::NOBODY);

        $this->get(route('applications.show', $application->id))->assertOk()->assertDontSee('Practise for the interview');
        $this->get(route('applications.practice', $application->id))->assertNotFound();
        $this->get(route('applications.mock-interview', $application->id))->assertNotFound();
    });

    it('closes the browser extension\'s API and its settings card', function (): void {
        $user = candidate();
        $token = $user->createToken('Browser extension', ['extension'])->plainTextToken;
        $this->withToken($token)->getJson(route('extension.profile'))->assertOk();

        switchFeature(Flags::EXTENSION, Flags::NOBODY);

        $this->withToken($token)->getJson(route('extension.profile'))->assertNotFound();
        $this->actingAs($user)->get(route('settings'))->assertOk()->assertDontSee('Browser extension');
    });

    it('takes queuing off the job search while the apply queue is off', function (): void {
        Queue::fake();
        $user = candidate();
        saveJobs([['title' => 'Remote PHP Developer', 'workMode' => 'remote']]);
        $listing = JobListing::query()->sole();
        Livewire::actingAs($user)->test(Discover::class)->assertSeeHtml('wire:click="queue('.$listing->id.')"');

        switchFeature(Flags::APPLY_QUEUE, Flags::NOBODY);

        Livewire::actingAs($user)->test(Discover::class)
            ->assertDontSeeHtml('wire:click="queue('.$listing->id.')"')
            ->call('queue', $listing->id)
            ->assertNotFound();
    });

    it('holds job alerts while job search is off, and sends them once it is back', function (): void {
        Notification::fake();
        $user = candidate();
        $user->savedSearches()->create(['frequency' => 'daily', 'checked_at' => now()]);
        $this->travel(2)->hours();
        saveJobs([['title' => 'Remote PHP Developer', 'workMode' => 'remote']]);
        $this->travel(1)->day();

        switchFeature(Flags::DISCOVER, Flags::NOBODY);
        $this->artisan('careercraft:send-job-alerts')->expectsOutput('Sent 0 job alerts.');

        switchFeature(Flags::DISCOVER, Flags::EVERYONE);
        $this->artisan('careercraft:send-job-alerts')->expectsOutput('Sent 1 job alerts.');
        Notification::assertSentTo($user, JobAlert::class);
    });
});

describe('The feature flags page', function (): void {
    it('switches parts of the app and logs each change, for whoever may', function (): void {
        $admin = teamMember(Access::ADMIN);
        $this->actingAs($admin);
        Filament::setCurrentPanel('admin');

        Livewire::test(FeatureFlags::class)
            ->assertSet('data.'.Flags::INSIGHTS, Flags::EVERYONE)
            ->fillForm([Flags::INSIGHTS => Flags::TEAM, Flags::EXTENSION => Flags::NOBODY])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(Flags::state(Flags::INSIGHTS))->toBe(Flags::TEAM)
            ->and(Flags::state(Flags::EXTENSION))->toBe(Flags::NOBODY)
            ->and(Flags::state(Flags::DISCOVER))->toBe(Flags::EVERYONE)
            ->and(AuditLog::query()->orderBy('id')->get()->map->only('actor_id', 'action', 'details')->all())->toBe([
                ['actor_id' => $admin->id, 'action' => AuditLog::FLAG_CHANGED, 'details' => ['feature' => Flags::INSIGHTS, 'from' => Flags::EVERYONE, 'to' => Flags::TEAM]],
                ['actor_id' => $admin->id, 'action' => AuditLog::FLAG_CHANGED, 'details' => ['feature' => Flags::EXTENSION, 'from' => Flags::EVERYONE, 'to' => Flags::NOBODY]],
            ]);
        $this->get('/admin/audit-logs')->assertSee('Insights: Everyone → Team only');
    });

    it('is only for those with the permission', function (): void {
        $this->actingAs(teamMember(Access::SUPPORT))->get('/admin/feature-flags')->assertForbidden();
        $this->actingAs(teamMember(Access::ADMIN))->get('/admin/feature-flags')->assertOk()->assertSee('Team only');
    });
});
