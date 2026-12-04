<?php

declare(strict_types=1);

use App\Models\Application;
use App\Models\User;
use App\Operations\Backups;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A database of its own, migrated, as the app's default connection: pg_dump and pg_restore
 * work on committed data in their own sessions, so they can't use the test's transaction.
 */
function scratchDatabase(): void
{
    $name = 'careercraft_backup_'.Str::lower(Str::random(10));
    $base = config('database.connections.pgsql');
    config([
        'database.connections.maintenance' => [...$base, 'database' => 'postgres'],
        'database.connections.scratch' => [...$base, 'database' => $name],
    ]);
    DB::connection('maintenance')->statement("CREATE DATABASE {$name}");
    $GLOBALS['scratch_database'] = $name;
    config(['database.default' => 'scratch']);
    Artisan::call('migrate', ['--database' => 'scratch', '--force' => true]);
}

beforeEach(function (): void {
    // Backups go to storage/app/backups, so the app's storage folder is a temporary one here.
    $this->realStorage = storage_path();
    $this->app->useStoragePath(sys_get_temp_dir().'/careercraft-storage-'.Str::random(10));
});

afterEach(function (): void {
    File::deleteDirectory(storage_path());
    $this->app->useStoragePath($this->realStorage);
    if (isset($GLOBALS['scratch_database'])) {
        config(['database.default' => 'pgsql']);
        DB::purge('scratch');
        DB::connection('maintenance')->statement("DROP DATABASE IF EXISTS {$GLOBALS['scratch_database']} WITH (FORCE)");
        DB::purge('maintenance');
        unset($GLOBALS['scratch_database']);
    }
});

it('restores the database and the stored documents from a backup', function (): void {
    scratchDatabase();
    $lena = User::factory()->create(['name' => 'Lena Brandt', 'email' => 'lena@example.com']);
    $application = Application::track($lena, ['title' => 'Product designer', 'company' => 'Hafenblick Studio']);
    Storage::disk('local')->put("applications/{$application->id}/cv.pdf", '%PDF-1.7 Lena Brandt');

    $backup = Backups::create();

    $lena->delete();
    User::factory()->create(['email' => 'jonas@example.com']);
    Storage::disk('local')->put("applications/{$application->id}/cv.pdf", 'changed');
    Storage::disk('local')->put('photos/jonas.jpg', 'jpeg bytes');

    Backups::restore($backup);

    expect(User::query()->pluck('email')->all())->toBe(['lena@example.com'])
        ->and(Application::query()->sole()->company)->toBe('Hafenblick Studio')
        ->and(Storage::disk('local')->allFiles())->toBe(["applications/{$application->id}/cv.pdf"])
        ->and(Storage::disk('local')->get("applications/{$application->id}/cv.pdf"))->toBe('%PDF-1.7 Lena Brandt');
});

it('encrypts the backup with the app key, and refuses one made with another key', function (): void {
    scratchDatabase();
    User::factory()->create(['email' => 'lena@example.com']);
    $backup = Backups::create();

    $zip = new ZipArchive;
    $zip->open($backup);
    expect($zip->statName('database.dump')['encryption_method'] ?? null)->toBe(ZipArchive::EM_AES_256)
        ->and($zip->getFromName('database.dump'))->toBeFalse();
    $zip->close();

    User::query()->delete();
    config(['app.key' => 'base64:'.base64_encode(Encrypter::generateKey('aes-256-cbc'))]);

    expect(fn () => Backups::restore($backup))->toThrow(RuntimeException::class, 'It was made by an app with a different APP_KEY')
        ->and(User::query()->count())->toBe(0);
});

it('keeps the latest fourteen backups', function (): void {
    scratchDatabase();
    File::ensureDirectoryExists(Backups::folder());
    foreach (range(1, 14) as $day) {
        File::put(sprintf('%s/careercraft-2026-11-%02d-020000.zip', Backups::folder(), $day), 'old');
    }

    $backup = Backups::create();

    expect(Backups::all())->toHaveCount(14)
        ->and(Backups::all()[0])->toEndWith('careercraft-2026-11-02-020000.zip')
        ->and(Backups::all()[13])->toBe($backup);
});

it('backs up and restores from the command line, asking before it replaces anything', function (): void {
    scratchDatabase();
    User::factory()->create(['email' => 'lena@example.com']);
    $this->artisan('careercraft:backup')->assertSuccessful();
    $backup = Backups::all()[0];
    User::query()->delete();

    $this->artisan('careercraft:restore', ['backup' => $backup])
        ->expectsConfirmation("This replaces every account, document and setting with what is in {$backup}. Continue?", 'no')
        ->assertFailed();
    expect(User::query()->count())->toBe(0);

    $this->artisan('careercraft:restore', ['backup' => $backup, '--force' => true])->expectsOutput("Restored {$backup}.")->assertSuccessful();
    expect(User::query()->pluck('email')->all())->toBe(['lena@example.com']);
});
