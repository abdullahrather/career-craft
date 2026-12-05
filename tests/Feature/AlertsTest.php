<?php

declare(strict_types=1);

use App\Admin\Access;
use App\Models\User;
use App\Notifications\OperationsAlert;
use App\Operations\Alerts;
use App\Operations\Backups;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/** The team: an admin and someone allowed to see how the app is running. */
function team(): array
{
    $admin = User::factory()->create(['locale' => 'de']);
    $admin->assignRole(Access::ADMIN);
    $operator = User::factory()->create(['locale' => 'en']);
    $operator->assignRole(Role::create(['name' => 'operator', 'guard_name' => 'web'])->givePermissionTo(Access::OPERATIONS));

    return [$admin, $operator];
}

/** The alert texts someone got, in their language. @return list<string> */
function alertsFor(User $user): array
{
    $texts = [];
    Notification::assertSentTo($user, OperationsAlert::class, function (OperationsAlert $alert) use ($user, &$texts): bool {
        app()->setLocale($user->preferredLocale());
        $texts[] = (string) $alert->toMail($user)->introLines[0];
        app()->setLocale('en');

        return true;
    });

    return $texts;
}

beforeEach(function (): void {
    Notification::fake();
    $this->realStorage = storage_path();
    $this->app->useStoragePath(sys_get_temp_dir().'/careercraft-storage-'.Str::random(10));
    // A backup from an hour ago, so only what a test sets up is wrong.
    File::ensureDirectoryExists(Backups::folder());
    touch(Backups::folder().'/careercraft-2026-12-05-020000.zip', now()->subHour()->getTimestamp());
});

afterEach(function (): void {
    File::deleteDirectory(storage_path());
    $this->app->useStoragePath($this->realStorage);
});

it('finds nothing wrong, and sends nothing, when all is well', function (): void {
    team();

    $this->artisan('careercraft:check-health')->expectsOutput('All is well.')->assertSuccessful();

    Notification::assertNothingSent();
});

it('emails the team about failed jobs, once an hour, in each person’s language', function (): void {
    [$admin, $operator] = team();
    $someone = User::factory()->create();
    foreach ([1, 2] as $i) {
        DB::table('failed_jobs')->insert(['uuid' => (string) Str::uuid(), 'connection' => 'redis', 'queue' => 'default', 'payload' => '{}', 'exception' => 'RuntimeException', 'failed_at' => now()->subMinutes(10)]);
    }

    $this->artisan('careercraft:check-health')->expectsOutput('2 jobs failed in the last hour.')->assertSuccessful();
    Alerts::check();

    expect(alertsFor($operator))->toBe(['2 jobs failed in the last hour.'])
        ->and(alertsFor($admin))->toBe(['2 Hintergrundaufgaben sind in der letzten Stunde fehlgeschlagen.']);
    Notification::assertNotSentTo($someone, OperationsAlert::class);

    // An hour on, a job that failed again alerts again (and only that: the worker ran a job).
    $this->travel(61)->minutes();
    Cache::forever(Alerts::HEARTBEAT, now()->getTimestamp());
    DB::table('failed_jobs')->insert(['uuid' => (string) Str::uuid(), 'connection' => 'redis', 'queue' => 'default', 'payload' => '{}', 'exception' => 'RuntimeException', 'failed_at' => now()]);
    Alerts::check();
    expect(alertsFor($operator))->toBe(['2 jobs failed in the last hour.', '1 job failed in the last hour.']);
});

it('tries again at the next check when an alert couldn’t be sent', function (): void {
    [, $operator] = team();
    File::delete(Backups::all());
    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('Mail is down'));
    Alerts::check();

    Notification::fake();
    Alerts::check();

    expect(alertsFor($operator))->toBe(['There is no backup yet.']);
});

it('alerts when the queue backs up', function (): void {
    [, $operator] = team();
    Queue::fake();
    foreach (range(1, Alerts::BACKLOG + 1) as $i) {
        Queue::push('job');
    }

    Alerts::check();

    expect(alertsFor($operator))->toBe(['101 jobs are waiting in the queue.']);
});

it('alerts when the queue worker has stopped running jobs', function (): void {
    [, $operator] = team();
    Cache::forever(Alerts::HEARTBEAT, now()->subMinutes(20)->getTimestamp());

    Alerts::check();

    expect(alertsFor($operator))->toBe(['The queue worker hasn’t run a job for 20 minutes.'])
        // The worker (here the test itself) ran the new heartbeat job.
        ->and(Cache::get(Alerts::HEARTBEAT))->toBe(now()->getTimestamp());
});

it('alerts when the latest backup is more than a day old, or there is none', function (): void {
    [, $operator] = team();
    touch(Backups::all()[0], now()->subHours(30)->getTimestamp());

    Alerts::check();
    File::delete(Backups::all());
    Cache::flush();
    Alerts::check();

    expect(alertsFor($operator))->toBe(['The latest backup is 30 hours old.', 'There is no backup yet.']);
});

it('alerts when Reverb is in use and can’t be reached', function (): void {
    [, $operator] = team();
    // Nothing listens on port 1, given as text as it comes from .env.
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.options.host' => '127.0.0.1', 'broadcasting.connections.reverb.options.port' => '1']);

    Alerts::check();

    expect(alertsFor($operator))->toBe(['Reverb at 127.0.0.1:1 can’t be reached, so “Online now” is stuck.']);
});

it('still sends the other alerts when Reverb is in use without REVERB_HOST', function (): void {
    [, $operator] = team();
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.options.host' => null, 'broadcasting.connections.reverb.options.port' => '1']);
    File::delete(Backups::all());

    Alerts::check();

    expect(alertsFor($operator))->toBe(['There is no backup yet.', 'Reverb at localhost:1 can’t be reached, so “Online now” is stuck.']);
});

it('emails the team about an error the app reports, once an hour for each place', function (): void {
    [, $operator] = team();

    foreach ([1, 2] as $i) {
        report(new RuntimeException('Gotenberg answered 503'));
    }
    report(new LogicException('Something else'));

    expect(alertsFor($operator))->toHaveCount(2)
        ->and(alertsFor($operator)[0])->toMatch('/^RuntimeException at tests\/Feature\/AlertsTest.php:\d+: Gotenberg answered 503$/')
        ->and(alertsFor($operator)[1])->toStartWith('LogicException at ');
});
