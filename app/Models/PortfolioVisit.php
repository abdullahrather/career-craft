<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One visitor's views of a portfolio page on one day, counted without cookies. The
 * visitor is a hash of a salt that changes every day, so no one can follow a person
 * from one day to the next, or work back to their address.
 *
 * @property int $id
 * @property int $portfolio_id
 * @property Carbon $day
 * @property string $visitor
 * @property string|null $referrer
 * @property int $views
 * @property-read Portfolio $portfolio
 */
final class PortfolioVisit extends Model
{
    /** Search engines, link previews and scripts, which aren't people reading the page. */
    private const string ROBOTS = '/bot|crawl|spider|slurp|preview|headless|curl|wget|python|^$/i';

    /** Counts a view of the page, unless it comes from a robot. */
    public static function record(Portfolio $portfolio, Request $request): void
    {
        $agent = (string) $request->userAgent();
        if (preg_match(self::ROBOTS, $agent) === 1) {
            return;
        }

        $day = today()->toDateString();
        // Kept only until the day after, then gone, so yesterday's hashes can't be made again.
        $salt = Cache::remember("portfolio-visit-salt:{$day}", now()->addDays(2), fn (): string => Str::random(32));
        $now = now();

        // One query, so two views at the same moment both count.
        DB::table('portfolio_visits')->upsert([[
            'portfolio_id' => $portfolio->id,
            'day' => $day,
            'visitor' => substr(hash('sha256', "{$salt}|{$portfolio->id}|{$request->ip()}|{$agent}"), 0, 16),
            'referrer' => self::referrer($request),
            'views' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['portfolio_id', 'day', 'visitor'], ['views' => DB::raw('portfolio_visits.views + 1'), 'updated_at' => $now]);
    }

    /** The other site the visitor came from, such as "linkedin.com", or null. */
    private static function referrer(Request $request): ?string
    {
        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        if (! is_string($host) || $host === '' || $host === $request->getHost()) {
            return null;
        }

        return Str::limit((string) preg_replace('/^www\./', '', Str::lower($host)), 255, '');
    }

    /** @return BelongsTo<Portfolio, $this> */
    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['day' => 'date', 'views' => 'integer'];
    }
}
