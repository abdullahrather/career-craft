<?php

declare(strict_types=1);

namespace App\Account;

use App\Models\Application;
use App\Models\ResumeVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Everything CareerCraft holds about one account, as a ZIP: one JSON file per table and the
 * account's files (photo, CV versions, the documents sent with applications).
 *
 * The rows are found by following the database's own keys: every table whose rows are deleted
 * with the account (ON DELETE CASCADE, directly or through a chain) belongs to it, so a table
 * added later is in the export without changes here. Secrets never are.
 */
final class DataExport
{
    /** Passwords, sign-in tokens, two-factor secrets and session internals. */
    private const array SECRET_COLUMNS = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'access_token', 'refresh_token', 'token', 'payload'];

    /** The account's own rows in tables that keep them when it's deleted, or that have no key to users. */
    private const array ALSO_OWNED = ['ai_usages' => 'user_id', 'audit_logs' => 'actor_id', 'subscriptions' => 'user_id'];

    /**
     * The account's rows, by table.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public static function tables(User $user): array
    {
        $children = self::cascadingChildren();
        $rows = ['users' => self::select('users', 'id', [$user->id])];
        $queue = [['users', [$user->id]]];

        while ($queue !== []) {
            [$parent, $ids] = array_shift($queue);
            foreach ($children[$parent] ?? [] as [$table, $column]) {
                $found = self::select($table, $column, $ids);
                $new = array_values(array_udiff($found, $rows[$table] ?? [], fn (array $a, array $b): int => self::key($a) <=> self::key($b)));
                if ($new === []) {
                    continue;
                }
                $rows[$table] = [...$rows[$table] ?? [], ...$new];
                $newIds = self::ids($new);
                if ($newIds !== []) {
                    $queue[] = [$table, $newIds];
                }
            }
        }

        foreach (self::ALSO_OWNED as $table => $column) {
            $rows[$table] = self::select($table, $column, [$user->id]);
        }
        // A session's id would sign a browser in, so only the device details go out.
        $rows['sessions'] = self::rows('sessions', DB::table('sessions')->where('user_id', $user->id)->get(['ip_address', 'user_agent', 'last_activity'])->all());
        $rows['subscription_items'] = self::select('subscription_items', 'subscription_id', self::ids($rows['subscriptions']));
        $rows['personal_access_tokens'] = self::rows('personal_access_tokens', DB::table('personal_access_tokens')->where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->id)->get()->all());
        $rows['roles'] = [];
        foreach ($user->getRoleNames() as $name) {
            $rows['roles'][] = ['name' => $name];
        }

        ksort($rows);

        return array_filter($rows, fn (array $table): bool => $table !== []);
    }

    /** Writes the ZIP to a temporary file and returns its path; the caller deletes it once sent. */
    public static function zip(User $user): string
    {
        $tables = self::tables($user);
        $path = tempnam(sys_get_temp_dir(), 'careercraft-export-');
        $zip = new ZipArchive;
        if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The export file could not be created.');
        }

        foreach ($tables as $table => $rows) {
            $zip->addFromString("data/{$table}.json", (string) json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        $disk = Storage::disk('local');
        foreach (self::files($tables) as $file) {
            $contents = $disk->get($file);
            if ($contents !== null) {
                $zip->addFromString("files/{$file}", $contents);
            }
        }

        $zip->close();

        return $path;
    }

    /**
     * The stored files that belong to the account.
     *
     * @param  array<string, list<array<string, mixed>>>  $tables
     * @return list<string>
     */
    private static function files(array $tables): array
    {
        $disk = Storage::disk('local');
        $files = array_values(array_filter(array_column($tables['profiles'] ?? [], 'photo_path'), is_string(...)));
        foreach (self::ids($tables['resumes'] ?? []) as $id) {
            $files = [...$files, ...$disk->allFiles(ResumeVersion::directory($id))];
        }
        foreach (self::ids($tables['applications'] ?? []) as $id) {
            $files = [...$files, ...$disk->allFiles(Application::directory($id))];
        }

        return array_values(array_unique(array_filter($files, $disk->exists(...))));
    }

    /**
     * For each table, the tables whose rows are deleted with its rows, and the key column.
     *
     * @return array<string, list<array{string, string}>>
     */
    private static function cascadingChildren(): array
    {
        $children = [];
        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            foreach (Schema::getForeignKeys($table) as $key) {
                if ($key['on_delete'] === 'cascade' && count($key['columns']) === 1 && $key['foreign_table'] !== $table) {
                    $children[$key['foreign_table']][] = [$table, $key['columns'][0]];
                }
            }
        }

        return $children;
    }

    /**
     * @param  list<int|string>  $ids
     * @return list<array<string, mixed>>
     */
    private static function select(string $table, string $column, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return self::rows($table, DB::table($table)->whereIn($column, $ids)->get()->all());
    }

    /**
     * @param  array<array-key, object>  $found
     * @return list<array<string, mixed>>
     */
    private static function rows(string $table, array $found): array
    {
        $rows = [];
        foreach ($found as $row) {
            /** @var array<string, mixed> $values */
            $values = get_object_vars($row);
            $rows[] = self::clean($table, $values);
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<int>
     */
    private static function ids(array $rows): array
    {
        return array_values(array_filter(array_column($rows, 'id'), is_int(...)));
    }

    /**
     * Without secrets, and with JSON columns as JSON rather than text.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function clean(string $table, array $row): array
    {
        /** @var array<string, list<string>> $json */
        static $json = [];
        if (! isset($json[$table])) {
            $json[$table] = [];
            foreach (Schema::getColumns($table) as $column) {
                if (in_array($column['type_name'], ['json', 'jsonb'], true)) {
                    $json[$table][] = $column['name'];
                }
            }
        }

        $row = array_diff_key($row, array_flip(self::SECRET_COLUMNS));
        foreach ($json[$table] as $column) {
            if (is_string($row[$column] ?? null)) {
                $row[$column] = json_decode($row[$column], true);
            }
        }

        return $row;
    }

    /** @param array<string, mixed> $row */
    private static function key(array $row): string
    {
        $id = $row['id'] ?? null;

        return is_int($id) || is_string($id) ? (string) $id : (string) json_encode($row);
    }
}
