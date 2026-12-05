<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

/**
 * The database queries of the Grafana dashboard (docker/monitoring), with Grafana's macros
 * filled in for the hour up to $now.
 *
 * @return array<string, string> each panel's query by its title
 */
function dashboardQueries(int $now): array
{
    $dashboard = json_decode((string) file_get_contents(base_path('docker/monitoring/grafana/dashboards/careercraft.json')), true);
    $queries = [];
    foreach ($dashboard['panels'] as $panel) {
        foreach ($panel['targets'] as $target) {
            if (isset($target['rawSql'])) {
                $queries[$panel['title']] = str_replace(
                    ['$__unixEpochFilter(bucket)', '$__unixEpochFrom()', '$__unixEpochTo()'],
                    ['bucket BETWEEN '.($now - 3600).' AND '.$now, (string) ($now - 3600), (string) $now],
                    $target['rawSql'],
                );
            }
        }
    }

    return $queries;
}

it('runs every database query of the Grafana dashboard against the app’s tables', function (): void {
    $now = now()->getTimestamp();
    $bucket = $now - $now % 60;
    DB::table('pulse_aggregates')->insert([
        ['bucket' => $bucket, 'period' => 60, 'type' => 'user_request', 'key' => '7', 'aggregate' => 'count', 'value' => 12, 'count' => null],
        ['bucket' => $bucket, 'period' => 360, 'type' => 'user_request', 'key' => '7', 'aggregate' => 'count', 'value' => 99, 'count' => null],
    ]);

    $queries = dashboardQueries($now);
    foreach ($queries as $query) {
        DB::select($query);
    }

    expect($queries)->toHaveCount(7)
        // The hour shown uses Pulse's one-minute buckets, not the six-minute ones.
        ->and(array_map(fn (object $row): array => [$row->metric, (int) $row->value], DB::select($queries['Requests by signed-in people'])))->toBe([['requests', 12]]);
});
