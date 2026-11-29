<?php

declare(strict_types=1);

use App\Livewire\Portfolio\Editor;
use App\Models\Portfolio;
use App\Models\PortfolioVisit;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

const BROWSER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36 Edg/140.0';

/** A published portfolio page for Jonas Keller. */
function visitedPortfolio(bool $published = true): Portfolio
{
    $user = User::factory()->create(['name' => 'Jonas Keller']);

    return $user->portfolio()->create(['slug' => 'jonas-keller', 'published' => $published, 'hidden_sections' => Portfolio::HIDDEN_AT_FIRST]);
}

describe('Counting visits', function (): void {
    it('counts each visitor once a day, with their views and where they came from', function (): void {
        $portfolio = visitedPortfolio();
        $this->travelTo('2026-12-01 09:00');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->withHeaders(['User-Agent' => BROWSER_AGENT, 'Referer' => 'https://www.LinkedIn.com/in/someone'])
            ->get('/p/jonas-keller')->assertOk();
        // The same person again, now clicking around on the site itself.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->withHeaders(['User-Agent' => BROWSER_AGENT, 'Referer' => url('/p/jonas-keller')])
            ->get('/p/jonas-keller')->assertOk();
        // Someone else, typing the address.
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])->withHeaders(['User-Agent' => BROWSER_AGENT, 'Referer' => ''])
            ->get('/p/jonas-keller')->assertOk();

        $visits = $portfolio->visits()->orderByDesc('views')->get();
        expect($visits)->toHaveCount(2)
            ->and($visits->pluck('views')->all())->toBe([2, 1])
            ->and($visits->pluck('referrer')->all())->toBe(['linkedin.com', null])
            ->and($visits->every(fn (PortfolioVisit $visit): bool => $visit->day->toDateString() === '2026-12-01'))->toBeTrue()
            ->and($visits->every(fn (PortfolioVisit $visit): bool => preg_match('/^[0-9a-f]{16}$/', $visit->visitor) === 1))->toBeTrue();
    });

    it("can't follow a visitor from one day to the next", function (): void {
        $portfolio = visitedPortfolio();
        $visit = fn () => $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->withHeaders(['User-Agent' => BROWSER_AGENT])->get('/p/jonas-keller')->assertOk();

        $this->travelTo('2026-12-01 23:50');
        $visit();
        expect(Cache::has('portfolio-visit-salt:2026-12-01'))->toBeTrue();
        $this->travelTo('2026-12-02 00:10');
        // The day's salt is gone as soon as the day ends.
        expect(Cache::has('portfolio-visit-salt:2026-12-01'))->toBeFalse();
        $visit();

        $visitors = $portfolio->visits()->orderBy('day')->pluck('visitor');
        expect($visitors)->toHaveCount(2)->and($visitors[0])->not->toBe($visitors[1]);
    });

    it("doesn't count the owner, robots, link checks or an unpublished page", function (): void {
        $portfolio = visitedPortfolio();

        $this->actingAs($portfolio->user)->withHeaders(['User-Agent' => BROWSER_AGENT])->get('/p/jonas-keller')->assertOk();
        auth()->logout();
        foreach (['Googlebot/2.1 (+http://www.google.com/bot.html)', 'Slackbot-LinkExpanding 1.0', 'Mozilla/5.0 HeadlessChrome/140.0', 'curl/8.5.0', ''] as $agent) {
            $this->withHeaders(['User-Agent' => $agent])->get('/p/jonas-keller')->assertOk();
        }
        $this->withHeaders(['User-Agent' => BROWSER_AGENT])->call('HEAD', '/p/jonas-keller')->assertOk();
        $portfolio->update(['published' => false]);
        $this->actingAs($portfolio->user)->withHeaders(['User-Agent' => BROWSER_AGENT])->get('/p/jonas-keller')->assertOk();

        expect($portfolio->visits()->count())->toBe(0);
    });
});

describe('Seeing visits', function (): void {
    it('shows the last 7 and 30 days, and where visitors came from', function (): void {
        $portfolio = visitedPortfolio();
        $this->travelTo('2026-12-31 12:00');
        $rows = [
            ['2026-12-31', 'linkedin.com', 3],
            ['2026-12-25', 'linkedin.com', 1],
            ['2026-12-20', 'github.com', 2],
            ['2026-12-02', null, 1],
            // Older than 30 days: not counted.
            ['2026-12-01', 'xing.com', 9],
        ];
        foreach ($rows as $index => [$day, $referrer, $views]) {
            $portfolio->visits()->forceCreate(['day' => $day, 'visitor' => str_pad((string) $index, 16, '0'), 'referrer' => $referrer, 'views' => $views]);
        }

        Livewire::actingAs($portfolio->user)->test(Editor::class)
            ->assertSee('Visitors')
            ->assertViewHas('visits', [
                'week' => ['visitors' => 2, 'views' => 4],
                'month' => ['visitors' => 4, 'views' => 7],
                'referrers' => ['linkedin.com' => 2, 'github.com' => 1],
            ])
            ->assertSeeInOrder(['Last 7 days', '2', 'visitors', '4 views', 'Last 30 days', '4', 'visitors', '7 views'])
            ->assertSeeInOrder(['Where visitors came from', 'linkedin.com', '2 visitors', 'github.com', '1 visitor'])
            ->assertDontSee('xing.com');
    });

    it('shows no visitors before there is a page', function (): void {
        Livewire::actingAs(User::factory()->create())->test(Editor::class)->assertViewHas('visits', null)->assertDontSee('Where visitors came from');
    });
});
