<?php

declare(strict_types=1);

use App\Admin\Access;
use App\Admin\Metrics;
use App\Billing\Codes;
use App\Filament\Widgets\BreakdownChart;
use App\Filament\Widgets\CodeCohortChart;
use App\Filament\Widgets\IndustryChart;
use App\Filament\Widgets\PlatformStats;
use App\Filament\Widgets\SignupsChart;
use App\Filament\Widgets\TargetRoleChart;
use App\Http\Controllers\ImpersonationController;
use App\Livewire\Profile\PersonalDetails;
use App\Models\CodeBatch;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/** Someone who signed up on a given day. */
function signedUpOn(string $day, array $profile = []): User
{
    $user = User::factory()->create(['created_at' => $day]);
    if ($profile !== []) {
        $user->careerProfile()->update($profile);
    }

    return $user;
}

describe('Active days', function (): void {
    it('notes once a day that a person used the app, and nothing for visitors', function (): void {
        $this->travelTo('2026-12-10 09:00');
        $user = candidate();

        $this->get('/')->assertOk();
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->get(route('profile'))->assertOk();
        expect(DB::table('activity_days')->where('user_id', $user->id)->pluck('day')->all())->toBe(['2026-12-10']);

        $this->travelTo('2026-12-11 08:00');
        $this->get(route('dashboard'));
        expect(DB::table('activity_days')->count())->toBe(2);
    });

    it('doesn\'t count an admin signed in as someone as that person\'s activity', function (): void {
        $user = candidate();

        $this->actingAs($user)->withSession([ImpersonationController::SESSION_KEY => 1])->get(route('dashboard'))->assertOk();

        expect(DB::table('activity_days')->count())->toBe(0);
    });
});

describe('The figures', function (): void {
    it('counts sign-ups and active people, and gives them day by day', function (): void {
        $this->travelTo('2026-12-15 12:00');
        signedUpOn('2026-12-15 08:00');
        signedUpOn('2026-12-14 08:00');
        $old = signedUpOn('2026-10-01 08:00');
        DB::table('activity_days')->insert([['user_id' => $old->id, 'day' => '2026-12-15'], ['user_id' => $old->id, 'day' => '2026-12-10']]);

        $daily = Metrics::daily(3);
        expect(Metrics::signups(today()))->toBe(1)
            ->and(Metrics::signups(today()->subDays(6)))->toBe(2)
            ->and(Metrics::signups())->toBe(3)
            ->and(Metrics::active(today()))->toBe(1)
            ->and(Metrics::active(today()->subDays(6)))->toBe(1)
            ->and($daily)->toBe(['days' => ['2026-12-13', '2026-12-14', '2026-12-15'], 'signups' => [0, 1, 1], 'active' => [0, 0, 1]]);
    });

    it('counts the people who came through each batch of codes', function (): void {
        $spring = Codes::makeBatch('spring', CodeBatch::LIFETIME, 1, usesPerCode: 5);
        Codes::makeBatch('quiet', CodeBatch::LIFETIME, 1);
        foreach ([candidate(), candidate()] as $user) {
            Codes::redeem($user, $spring->codes()->sole()->code);
        }

        expect(Metrics::codeCohort())->toBe([['batch' => 'spring', 'kind' => 'lifetime', 'people' => 2]])
            ->and(Metrics::codePeople())->toBe(2);
    });

    it('breaks people down by industry, with those who haven\'t said under "Not set"', function (): void {
        signedUpOn('2026-12-01', ['industry' => 'software']);
        signedUpOn('2026-12-01', ['industry' => 'software']);
        signedUpOn('2026-12-01', ['industry' => 'healthcare']);
        signedUpOn('2026-12-01');

        expect(Metrics::industries())->toBe(['Software and IT' => 2, 'Healthcare' => 1, 'Not set' => 1]);
    });

    it('groups target roles by the first part of the headline, and counts the rest together', function (): void {
        foreach (['Backend developer, PHP and Laravel', 'backend developer', 'Backend Developer – Symfony', 'Product designer'] as $headline) {
            signedUpOn('2026-12-01', ['headline' => $headline]);
        }
        foreach (range(1, Metrics::TOP_ROLES) as $number) {
            signedUpOn('2026-12-01', ['headline' => "Role {$number}"]);
        }

        $roles = Metrics::targetRoles();
        expect(array_slice($roles, 0, 1, true))->toBe(['backend developer' => 3])
            ->and($roles)->toHaveCount(Metrics::TOP_ROLES + 1)
            ->and(array_key_last($roles))->toBe('Other roles')
            ->and(Metrics::role('Senior Data Analyst (SQL, Power BI)'))->toBe('senior data analyst')
            ->and(Metrics::role('UX Designer | Figma'))->toBe('ux designer')
            ->and(Metrics::role('Senior Data Analyst at Rheinfracht'))->toBe('senior data analyst')
            ->and(Metrics::role('Entwicklerin bei Hafenblick'))->toBe('entwicklerin')
            ->and(Metrics::role('Data Scientist'))->toBe('data scientist')
            ->and(Metrics::role(''))->toBe('');
    });
});

describe('Target roles that are numbers', function (): void {
    it('keeps a headline such as "911" as its own role, after the others', function (): void {
        signedUpOn('2026-12-01', ['headline' => '911']);
        signedUpOn('2026-12-01', ['headline' => 'Backend developer']);
        signedUpOn('2026-12-01', ['headline' => 'Backend developer']);
        signedUpOn('2026-12-01');

        expect(Metrics::targetRoles())->toBe(['backend developer' => 2, '911' => 1, 'Not set' => 1]);
    });
});

describe('A chart of people per group', function (): void {
    it('works out its counts once per render', function (): void {
        $admin = User::factory()->create();
        $admin->assignRole(Access::ADMIN);
        $this->actingAs($admin);
        CountingChart::$calls = 0;

        Livewire::test(CountingChart::class)->assertSee('No one yet.');

        expect(CountingChart::$calls)->toBe(1);
    });
});

describe('Industry on the profile', function (): void {
    it('is chosen from the list, and can be left out', function (): void {
        $user = candidate();

        Livewire::actingAs($user)->test(PersonalDetails::class)
            ->assertSee('Industry')
            ->set('industry', 'logistics')->call('save')->assertHasNoErrors()
            ->set('industry', 'space-mining')->call('save')->assertHasErrors('industry')
            ->set('industry', '')->call('save')->assertHasNoErrors();

        expect($user->careerProfile()->industry)->toBeNull();
    });
});

describe('The admin dashboard', function (): void {
    it('shows the figures to whoever may see them', function (): void {
        $admin = User::factory()->create();
        $admin->assignRole(Access::ADMIN);
        $support = User::factory()->create();
        $support->assignRole(Access::SUPPORT);
        $widgets = [PlatformStats::class, SignupsChart::class, IndustryChart::class, TargetRoleChart::class, CodeCohortChart::class];

        $this->actingAs($admin);
        Filament::setCurrentPanel('admin');
        $this->get('/admin')->assertOk();
        foreach ($widgets as $widget) {
            expect($widget::canView())->toBeTrue();
        }
        Livewire::test(PlatformStats::class)->assertSee('Sign-ups today')->assertSee('Active today')->assertSee('Came with a code');
        Livewire::test(SignupsChart::class)->assertSee('Sign-ups and active people, last 30 days');
        Livewire::test(IndustryChart::class)->assertSee('People by industry');
        Livewire::test(CodeCohortChart::class)->assertSee('People by code batch')->assertSee('No one yet.');

        $this->actingAs($support);
        foreach ($widgets as $widget) {
            expect($widget::canView())->toBeFalse();
        }
    });
});

/** A chart that counts how often its counts are worked out. */
final class CountingChart extends BreakdownChart
{
    public static int $calls = 0;

    protected function counts(): array
    {
        self::$calls++;

        return [];
    }
}
