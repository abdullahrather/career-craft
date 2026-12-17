<?php

declare(strict_types=1);

use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
 * The performance budget for pages: how many database queries each main page may make, and
 * how much CSS and JavaScript every page loads. A page that goes over has become slower;
 * raise a budget only when the extra work is worth it.
 */

/** Most queries each page may make, for an account with plenty in it. */
const QUERY_BUDGET = [
    '/dashboard' => 18,
    '/applications' => 6,
    '/resumes' => 6,
    '/jobs' => 8,
    '/discover' => 15,
    '/insights' => 10,
    '/profile' => 32,
    '/settings' => 12,
    '/apply-queue' => 8,
    '/portfolio' => 8,
];

/** Most kilobytes, gzipped, of what the layouts load (see @vite in resources/views). */
const ASSET_BUDGET_KB = [
    // 13 since the 2026 design system (larger type, surfaces, button styles, motion). Measure with an
    // empty storage/framework/views: stale compiled views there add classes the real build doesn't have.
    'resources/css/app.css' => 13,
    'resources/js/app.js' => 5,
    // Only for those who join "Online now", when Reverb is set up.
    'resources/js/online.js' => 30,
];

/** Applications at every stage, CVs and letters, and jobs on the job pages. */
function growAccount(User $user, int $count): void
{
    foreach (range(1, $count) as $i) {
        Application::track($user, ['title' => "Product designer {$i}", 'company' => "Hafenblick {$i}"])
            ->moveTo(['applied', 'interviewing', 'offer', 'rejected'][$i % 4]);
        resumeFor($user);
        readyLetter($user);
    }
    saveJobs(array_map(fn (int $i): array => ['title' => "UX designer {$i}"], range(1, $count)));
}

/** @return array<string, int> each page's queries */
function queriesPerPage(User $user): array
{
    $counts = [];
    foreach (array_keys(QUERY_BUDGET) as $page) {
        // Once first, so what a page caches for the next visit doesn't count.
        test()->actingAs($user)->get($page)->assertOk();
        DB::flushQueryLog();
        DB::enableQueryLog();
        test()->actingAs($user)->get($page)->assertOk();
        $counts[$page] = count(DB::getQueryLog());
        DB::disableQueryLog();
    }

    return $counts;
}

it('keeps each main page within its query budget, however much an account holds', function (): void {
    $user = candidate();
    growAccount($user, 12);
    $before = queriesPerPage($user);

    growAccount($user, 10);
    $after = queriesPerPage($user);

    foreach (QUERY_BUDGET as $page => $budget) {
        expect($after[$page])->toBeLessThanOrEqual($budget, "{$page} made {$after[$page]} queries; its budget is {$budget}.");
    }
    // More applications, CVs, letters and jobs don't mean more queries (no query per row).
    expect($after)->toBe($before);
});

it('keeps the CSS and JavaScript every page loads within budget', function (): void {
    $manifest = public_path('build/manifest.json');
    expect(is_file($manifest))->toBeTrue('Build the frontend first: npm run build.');
    $entries = json_decode((string) file_get_contents($manifest), true);

    foreach (ASSET_BUDGET_KB as $entry => $budget) {
        $size = strlen((string) gzencode((string) file_get_contents(public_path('build/'.$entries[$entry]['file'])), 9)) / 1024;

        expect($size)->toBeLessThanOrEqual($budget, sprintf('%s is %.1f KB gzipped; its budget is %d KB.', $entry, $size, $budget));
    }
});
