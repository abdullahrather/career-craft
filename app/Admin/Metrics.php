<?php

declare(strict_types=1);

namespace App\Admin;

use App\Models\CodeBatch;
use App\Models\User;
use App\Support\Industries;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The platform's figures for the admin panel: sign-ups, the people active on each day
 * (from activity_days), who came through codes, and what people work in and look for.
 */
final class Metrics
{
    /** How many target roles the breakdown lists; the rest are counted together. */
    public const int TOP_ROLES = 10;

    public static function signups(?Carbon $since = null): int
    {
        return User::query()->when($since, fn ($query) => $query->where('created_at', '>=', $since))->count();
    }

    /** Different people who used the app on or since a day. */
    public static function active(Carbon $since): int
    {
        return DB::table('activity_days')->where('day', '>=', $since->toDateString())->distinct()->count('user_id');
    }

    /**
     * Sign-ups and active people for each of the last days, oldest first.
     *
     * @return array{days: list<string>, signups: list<int>, active: list<int>}
     */
    public static function daily(int $days = 30): array
    {
        $from = today()->subDays($days - 1);
        $signups = User::query()->where('created_at', '>=', $from)
            ->selectRaw('date(created_at) as day, count(*) as total')->groupBy('day')->pluck('total', 'day');
        $active = DB::table('activity_days')->where('day', '>=', $from->toDateString())
            ->selectRaw('day, count(*) as total')->groupBy('day')->pluck('total', 'day');

        $series = ['days' => [], 'signups' => [], 'active' => []];
        for ($day = $from->copy(); $day->lte(today()); $day->addDay()) {
            $key = $day->toDateString();
            $series['days'][] = $key;
            $series['signups'][] = self::number($signups[$key] ?? 0);
            $series['active'][] = self::number($active[$key] ?? 0);
        }

        return $series;
    }

    /**
     * The people who redeemed a code, per batch, biggest first.
     *
     * @return list<array{batch: string, kind: string, people: int}>
     */
    public static function codeCohort(): array
    {
        return array_values(CodeBatch::query()
            ->join('codes', 'codes.code_batch_id', '=', 'code_batches.id')
            ->join('code_redemptions', 'code_redemptions.code_id', '=', 'codes.id')
            ->groupBy('code_batches.id', 'code_batches.name', 'code_batches.kind')
            ->orderByDesc('people')
            ->get(['code_batches.name', 'code_batches.kind', DB::raw('count(distinct code_redemptions.user_id) as people')])
            ->map(fn (CodeBatch $batch): array => ['batch' => $batch->name, 'kind' => $batch->kind, 'people' => self::number($batch->getAttribute('people'))])
            ->all());
    }

    /** Different people who redeemed any code. */
    public static function codePeople(): int
    {
        return DB::table('code_redemptions')->distinct()->count('user_id');
    }

    /**
     * People per industry, with those who haven't said, or never opened their profile,
     * under "Not set".
     *
     * @return array<int|string, int> Industry name => people, biggest first.
     */
    public static function industries(): array
    {
        $counts = User::query()->leftJoin('profiles', 'profiles.user_id', '=', 'users.id')
            ->selectRaw('profiles.industry as industry, count(*) as total')->groupBy('profiles.industry')->pluck('total', 'industry');
        $names = Industries::options();
        $result = [];
        $unset = 0;
        foreach ($counts as $industry => $total) {
            if (! is_string($industry) || $industry === '') {
                $unset += self::number($total);

                continue;
            }
            $label = $names[$industry] ?? $industry;
            $result[$label] = ($result[$label] ?? 0) + self::number($total);
        }

        return self::ranked($result, [__('Not set') => $unset]);
    }

    /**
     * People per role they do or want, from the profile headline: its first part, in lower
     * case, so "Backend developer, PHP and Laravel" counts as "backend developer".
     *
     * @return array<int|string, int> Role => people, biggest first, the rest under "Other roles".
     */
    public static function targetRoles(): array
    {
        // Counted per headline in the database, so only the different headlines come to PHP to be read as roles.
        $headlines = User::query()->leftJoin('profiles', 'profiles.user_id', '=', 'users.id')
            ->selectRaw('profiles.headline as headline, count(*) as total')->groupBy('profiles.headline')->get();
        $roles = [];
        $unset = 0;
        foreach ($headlines as $row) {
            $headline = $row->getAttribute('headline');
            $total = self::number($row->getAttribute('total'));
            $role = self::role(is_string($headline) ? $headline : '');
            if ($role === '') {
                $unset += $total;

                continue;
            }
            $roles[$role] = ($roles[$role] ?? 0) + $total;
        }
        $ranked = self::ranked($roles, []);
        $top = array_slice($ranked, 0, self::TOP_ROLES, true);

        return self::ranked($top, [__('Other roles') => array_sum(array_slice($ranked, self::TOP_ROLES, null, true)), __('Not set') => $unset]);
    }

    /**
     * Groups biggest first, then by name, so the charts read the same each time; the
     * catch-all groups, such as "Not set", come last and only when they have anyone.
     *
     * A role such as "911" comes as a number key, so keys are compared as text and merged
     * with +, which keeps them, rather than spread, which would renumber them.
     *
     * @param  array<int|string, int>  $groups
     * @param  array<string, int>  $last
     * @return array<int|string, int>
     */
    private static function ranked(array $groups, array $last): array
    {
        uksort($groups, fn (int|string $a, int|string $b): int => [$groups[$b], (string) $a] <=> [$groups[$a], (string) $b]);

        return $groups + array_filter($last);
    }

    /** A count from the database, which may come as a string. */
    private static function number(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /** "Senior Backend Developer – PHP | Laravel" and "Data Analyst at Rheinfracht" are "senior backend developer" and "data analyst". */
    public static function role(string $headline): string
    {
        $first = preg_split('/\s*(?:,|\||–|—|\s-\s|\(|·)\s*|\s+(?:at|bei)\s+/iu', trim($headline)) ?: [''];

        return mb_strtolower(trim($first[0]));
    }
}
