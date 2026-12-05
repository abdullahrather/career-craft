<?php

declare(strict_types=1);

use App\Account\Retention;
use App\Admin\Access;
use App\Applications\DailyReminders;
use App\Billing\Codes;
use App\Billing\Plans;
use App\Jobs\CheckMailbox;
use App\Jobs\ImportCompanyBoard;
use App\Jobs\ImportJobListings;
use App\JobSearch\JobAlerts;
use App\Models\Code;
use App\Models\CodeBatch;
use App\Models\FollowedBoard;
use App\Models\JobListing;
use App\Models\Mailbox;
use App\Models\SavedSearch;
use App\Models\User;
use App\Operations\Alerts;
use App\Operations\Backups;
use App\Support\EncryptedFilesystem;
use App\Workspaces\DemoWorkspace;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Admins change the platform's settings, such as which AI provider it uses.
Artisan::command('careercraft:admin {email} {--remove : Take admin rights away}', function (string $email): int {
    $user = User::query()->where('email', $email)->first();
    if ($user === null) {
        $this->error("There is no account for {$email}.");

        return 1;
    }

    $this->option('remove') ? $user->removeRole(Access::ADMIN) : $user->assignRole(Access::ADMIN);
    $this->info($user->hasRole(Access::ADMIN) ? "{$email} is now an admin." : "{$email} is no longer an admin.");

    return 0;
})->purpose('Make an account an admin, or take admin rights away');

// Ten fictional candidates with CVs in a coach's workspace, to try coaching with.
Artisan::command('careercraft:demo-workspace {email : The coach, who owns the workspace}', function (string $email): int {
    $owner = User::query()->where('email', $email)->first();
    if ($owner === null) {
        $this->error("There is no account for {$email}.");

        return 1;
    }

    $added = DemoWorkspace::fill($owner);
    $this->info("Added {$added} fictional candidates to the workspace of {$email}.");

    return 0;
})->purpose('Fill a coach\'s workspace with ten fictional candidates');

// Puts an account on a plan by hand, such as a Pro plan given for free.
Artisan::command('careercraft:plan {email} {plan : free, pro or lifetime}', function (string $email, string $plan): int {
    $user = User::query()->where('email', $email)->first();
    if ($user === null) {
        $this->error("There is no account for {$email}.");

        return 1;
    }
    if (! in_array($plan, Plans::NAMES, true)) {
        $this->error('The plan must be one of: '.implode(', ', Plans::NAMES).'.');

        return 1;
    }

    $user->forceFill(['plan' => $plan])->save();
    $this->info("{$email} is now on the {$plan} plan.");

    return 0;
})->purpose('Put an account on a plan');

// A batch of redeemable codes, such as for a deal on a software marketplace, written to a CSV file.
Artisan::command('careercraft:codes {name : A name for the batch, such as marketplace-2026} {count : How many codes}
    {--lifetime : Codes for the Lifetime plan}
    {--percent= : Or codes for a discount: the percentage off the next payment, 1 to 99}
    {--uses=1 : How many times each code can be used}
    {--expires= : The last day the codes work, as YYYY-MM-DD}', function (string $name, string $count): int {
    $option = fn (string $name): ?string => is_string($this->option($name)) || is_int($this->option($name)) ? (string) $this->option($name) : null;
    $percent = $option('percent');
    $expires = $option('expires');
    $uses = $option('uses') ?? '1';
    $expiresAt = $expires !== null && Carbon::canBeCreatedFromFormat($expires, 'Y-m-d') ? Carbon::createFromFormat('Y-m-d', $expires)?->endOfDay() : null;
    $problem = match (true) {
        CodeBatch::query()->where('name', $name)->exists() => "There is a batch called {$name} already.",
        // Each batch gets its own file, named after it: two names alike but for case or spaces would share one.
        Str::slug($name) === '' => 'The name needs letters or digits, for the file name.',
        CodeBatch::query()->pluck('name')->contains(fn (string $other): bool => Str::slug($other) === Str::slug($name)) => 'Another batch has the same file name, codes/'.Str::slug($name).'.csv. Choose a name that differs by more than case, spaces or dashes.',
        ! ctype_digit($count) || (int) $count < 1 || (int) $count > 10000 => 'The count must be a whole number from 1 to 10000.',
        $this->option('lifetime') === ($percent !== null) => 'Choose either --lifetime or --percent.',
        $percent !== null && (! ctype_digit($percent) || (int) $percent < 1 || (int) $percent > 99) => 'The percentage must be a whole number from 1 to 99.',
        ! ctype_digit($uses) || (int) $uses < 1 => 'Each code must be usable at least once.',
        $expires !== null && ($expiresAt === null || $expiresAt->isPast()) => 'The expiry must be a date from today on, as YYYY-MM-DD.',
        default => null,
    };
    if ($problem !== null) {
        $this->error($problem);

        return 1;
    }

    $batch = Codes::makeBatch(
        $name,
        $percent !== null ? CodeBatch::DISCOUNT : CodeBatch::LIFETIME,
        (int) $count,
        $percent !== null ? (int) $percent : null,
        (int) $uses,
        $expiresAt,
    );
    $file = 'codes/'.Str::slug($name).'.csv';
    $lines = ['code', ...$batch->codes()->orderBy('id')->get()->map(fn (Code $code): string => $code->formatted())];
    // On the plain disk, so the admin can open the file.
    Storage::disk('plain')->put($file, implode("\n", $lines)."\n");

    $this->info('Made '.$count.' '.Str::plural('code', (int) $count)." in the batch {$name}. They are in ".Storage::disk('plain')->path($file));

    return 0;
})->purpose('Make a batch of redeemable codes for the Lifetime plan or a discount');

// How far each batch of codes has been used.
Artisan::command('careercraft:code-batches', function (): int {
    $rows = CodeBatch::query()->withCount('codes')->withSum('codes', 'redemptions')->orderBy('id')->get()
        ->map(fn (CodeBatch $batch): array => [
            $batch->name,
            $batch->kind === CodeBatch::LIFETIME ? 'Lifetime' : "{$batch->percent_off}% off",
            $batch->codes_count,
            $batch->uses_per_code,
            is_numeric($batch->getAttribute('codes_sum_redemptions')) ? (int) $batch->getAttribute('codes_sum_redemptions') : 0,
            $batch->expires_at?->toDateString() ?? 'never',
        ]);
    $this->table(['Batch', 'For', 'Codes', 'Uses per code', 'Redeemed', 'Expires'], $rows->all());

    return 0;
})->purpose('List the batches of codes and how often they have been redeemed');

// Every day: each followed company board and each saved search is fetched again, and jobs
// no source has shown for a month are deleted. The scheduler service in compose.yaml runs it.
Artisan::command('careercraft:refresh-jobs', function (): int {
    $boards = FollowedBoard::query()->select(['board', 'slug'])->distinct()->get();
    foreach ($boards as $followed) {
        ImportCompanyBoard::dispatch($followed->board, $followed->slug);
    }
    $searches = SavedSearch::query()->select(['what', 'where'])->selectRaw('min(user_id) as user_id')->groupBy(['what', 'where'])->get();
    foreach ($searches as $search) {
        ImportJobListings::fetch($search->what, $search->where, $search->user_id);
    }
    $deleted = JobListing::query()->where('last_seen_at', '<', now()->subDays(JobListing::KEEP_DAYS))->toBase()->delete();
    $this->info("Refreshing {$boards->count()} company boards and {$searches->count()} saved searches. Deleted {$deleted} old jobs.");

    return 0;
})->purpose('Fetch followed company boards and saved searches again, and delete old jobs');

// The saved searches' new jobs, by email, an hour after the refresh has fetched them.
Artisan::command('careercraft:send-job-alerts', function (): int {
    $this->info('Sent '.JobAlerts::send(now()).' job alerts.');

    return 0;
})->purpose('Email saved searches their new jobs');

// The morning email on applications: tasks due, interviews coming up, follow-ups.
Artisan::command('careercraft:send-reminders', function (): int {
    $this->info('Sent '.DailyReminders::send(now()).' reminder emails.');

    return 0;
})->purpose('Email people their tasks, interviews and follow-ups for the day');

// Connected mailboxes, for employers' replies. One whose server refused the login waits until
// the candidate saves its settings again or checks it by hand, so a changed password isn't
// retried against their server every quarter hour. Other failures are simply tried again.
Artisan::command('careercraft:check-mailboxes', function (): int {
    $mailboxes = Mailbox::query()->where('login_failed', false)->get(['id']);
    foreach ($mailboxes as $mailbox) {
        CheckMailbox::dispatch($mailbox->id);
    }
    $this->info("Checking {$mailboxes->count()} mailboxes.");

    return 0;
})->purpose('Check connected mailboxes for replies to applications');

// Encrypts the documents stored before encryption was turned on; the app reads both meanwhile.
Artisan::command('careercraft:encrypt-files', function (): int {
    $disk = Storage::disk('local');
    $count = 0;
    foreach ($disk->allFiles() as $file) {
        // Livewire's old temporary uploads, code batches and hidden files (the folder's
        // .gitignore) aren't documents.
        if (Str::startsWith($file, ['livewire-tmp/', 'codes/']) || str_starts_with(basename($file), '.')) {
            continue;
        }
        $stored = (string) file_get_contents($disk->path($file));
        if (! EncryptedFilesystem::isEncrypted($stored)) {
            $disk->put($file, $stored);
            $count++;
        }
    }
    $this->info("Encrypted {$count} ".Str::plural('file', $count).'.');

    return 0;
})->purpose('Encrypt documents stored before encryption at rest');

// Emails, sent document copies and import drafts go once past their time (see App\Account\Retention).
Artisan::command('careercraft:prune', function (): int {
    $pruned = Retention::prune();
    $this->info("Deleted {$pruned['emails']} emails, the document copies of {$pruned['documents']} applications and {$pruned['imports']} import drafts.");

    return 0;
})->purpose('Delete what is past its retention period');

// The database and stored documents, kept for two weeks (see App\Operations\Backups).
Artisan::command('careercraft:backup', function (): int {
    $this->info('Backed up to '.Backups::create());

    return 0;
})->purpose('Back up the database and stored documents');

Artisan::command('careercraft:restore {backup : The backup file, such as storage/app/backups/careercraft-2026-12-04-020000.zip} {--force : Don\'t ask first}', function (string $backup): int {
    if (! $this->option('force') && ! $this->confirm("This replaces every account, document and setting with what is in {$backup}. Continue?")) {
        return 1;
    }
    Backups::restore($backup);
    $this->info("Restored {$backup}.");

    return 0;
})->purpose('Replace the database and stored documents with a backup');

// Failed jobs, the queue, backups and Reverb, with an email to the team about what is wrong.
Artisan::command('careercraft:check-health', function (): int {
    $problems = Alerts::check();
    foreach ($problems as $text) {
        $this->warn($text());
    }
    if ($problems === []) {
        $this->info('All is well.');
    }

    return 0;
})->purpose('Check the queue, backups and Reverb, and email the team about problems');

// Fictional accounts for the load test in docker/loadtest, one per virtual user, so the
// per-person rate limit and the sign-in limit don't decide the result.
Artisan::command('careercraft:load-test-users {count=20} {--remove : Delete them again}', function (string $count): int {
    if (app()->isProduction()) {
        $this->error('Load-test accounts are for a local copy of the app, not production.');

        return 1;
    }
    $accounts = User::query()->where('email', 'like', 'load-%@careercraft.test');
    if ($this->option('remove')) {
        $ids = $accounts->pluck('id')->map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0);
        $keys = $ids->map(fn (int $id): string => (string) $id);
        // Their sessions, and Pulse's figures about them, go with them.
        DB::table('sessions')->whereIn('user_id', $ids)->delete();
        DB::table('pulse_entries')->where('type', 'user_request')->whereIn('key', $keys)->delete();
        DB::table('pulse_aggregates')->where('type', 'user_request')->whereIn('key', $keys)->delete();
        User::query()->whereIn('id', $ids)->delete();
        $removed = $ids->count();
        $this->info("Deleted {$removed} load-test ".Str::plural('account', $removed).'.');

        return 0;
    }
    foreach (range(1, max(1, (int) $count)) as $n) {
        $user = User::query()->firstOrCreate(['email' => "load-{$n}@careercraft.test"], ['name' => "Load Test {$n}", 'password' => 'load-test-password', 'locale' => 'en']);
        $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
    }
    $this->info("{$count} load-test accounts are ready: load-1@careercraft.test and on, password load-test-password.");

    return 0;
})->purpose('Make (or with --remove delete) fictional accounts for the load test');

Schedule::command('careercraft:check-health')->everyFiveMinutes();
Schedule::command('careercraft:backup')->dailyAt('02:00');
Schedule::command('careercraft:prune')->dailyAt('03:00');
Schedule::command('careercraft:refresh-jobs')->dailyAt('06:00');
Schedule::command('careercraft:check-mailboxes')->everyFifteenMinutes();
Schedule::command('careercraft:send-job-alerts')->dailyAt('07:00');
Schedule::command('careercraft:send-reminders')->dailyAt('07:30');
