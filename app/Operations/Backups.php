<?php

declare(strict_types=1);

namespace App\Operations;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * A backup is one ZIP in storage/app/backups: the database (pg_dump's own format) and every
 * stored document, encrypted with AES-256 under the app key. Documents are already encrypted
 * with that key, so a backup can only be restored by an app with the same APP_KEY.
 */
final class Backups
{
    /** Backups kept; older ones are deleted when a new one is made. */
    public const int KEEP = 14;

    public static function folder(): string
    {
        return storage_path('app/backups');
    }

    /** Makes a backup and gives back its path. */
    public static function create(): string
    {
        File::ensureDirectoryExists(self::folder());
        $path = self::folder().'/careercraft-'.now()->format('Y-m-d-His').'.zip';
        $dump = self::temporary();

        try {
            self::postgres('pg_dump', ['--format=custom', '--file', $dump]);

            $zip = new ZipArchive;
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new RuntimeException("The backup {$path} can't be written.");
            }
            self::add($zip, 'database.dump', $dump);
            $disk = Storage::disk('local');
            foreach ($disk->allFiles() as $file) {
                // As stored, so documents stay encrypted.
                self::add($zip, "files/{$file}", $disk->path($file));
            }
            if (! $zip->close()) {
                throw new RuntimeException("The backup {$path} can't be written.");
            }
        } catch (Throwable $e) {
            File::delete($path);

            throw $e;
        } finally {
            File::delete($dump);
        }

        foreach (array_slice(array_reverse(self::all()), self::KEEP) as $old) {
            File::delete($old);
        }

        return $path;
    }

    /**
     * Every backup, oldest first.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        $paths = array_values(array_filter(File::glob(self::folder().'/careercraft-*.zip'), is_string(...)));
        sort($paths);

        return $paths;
    }

    /** Replaces the database and the stored documents with the backup at $path. */
    public static function restore(string $path): void
    {
        $zip = new ZipArchive;
        if (! is_file($path) || $zip->open($path) !== true) {
            throw new RuntimeException("{$path} isn't a backup.");
        }
        $folder = self::temporary();
        File::delete($folder);

        try {
            $zip->setPassword(self::password());
            if ($zip->locateName('database.dump') === false || ! $zip->extractTo($folder)) {
                throw new RuntimeException("{$path} can't be opened. It was made by an app with a different APP_KEY, or it is damaged.");
            }
            $zip->close();

            // All or nothing: a failed restore leaves the database as it was.
            self::postgres('pg_restore', ['--clean', '--if-exists', '--single-transaction', '--exit-on-error', '--dbname', DB::connection()->getDatabaseName(), "{$folder}/database.dump"]);

            $disk = Storage::disk('local');
            foreach ($disk->directories() as $directory) {
                $disk->deleteDirectory($directory);
            }
            $disk->delete($disk->files());
            if (is_dir("{$folder}/files")) {
                foreach (File::allFiles("{$folder}/files", true) as $file) {
                    $target = $disk->path($file->getRelativePathname());
                    File::ensureDirectoryExists(dirname($target));
                    File::copy($file->getPathname(), $target);
                }
            }
        } finally {
            File::deleteDirectory($folder);
        }
    }

    private static function add(ZipArchive $zip, string $name, string $file): void
    {
        $zip->addFile($file, $name);
        $zip->setEncryptionName($name, ZipArchive::EM_AES_256, self::password());
    }

    private static function password(): string
    {
        return config()->string('app.key');
    }

    private static function temporary(): string
    {
        return sys_get_temp_dir().'/careercraft-backup-'.Str::random(16);
    }

    /**
     * Runs pg_dump or pg_restore against the app's database.
     *
     * @param  list<string>  $arguments
     */
    private static function postgres(string $tool, array $arguments): void
    {
        $connection = DB::connection();
        $setting = function (string $key) use ($connection): string {
            $value = $connection->getConfig($key);

            return is_scalar($value) ? (string) $value : '';
        };
        $result = Process::env(['PGPASSWORD' => $setting('password')])
            ->timeout(3600)
            ->run([
                $tool, '--no-owner', '--no-privileges',
                '--host', $setting('host'),
                '--port', $setting('port'),
                '--username', $setting('username'),
                ...$arguments,
                ...($tool === 'pg_dump' ? [$connection->getDatabaseName()] : []),
            ]);
        if ($result->failed()) {
            throw new RuntimeException("{$tool} failed: ".trim($result->errorOutput()));
        }
    }
}
