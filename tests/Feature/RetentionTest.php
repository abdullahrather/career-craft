<?php

declare(strict_types=1);

use App\Account\Retention;
use App\Models\Application;
use App\Models\ProfileImport;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

/** An application recorded $monthsAgo months ago, with its CV and letter copies and one email each way. */
function applicationFrom(User $user, int $monthsAgo): Application
{
    $application = recordedApplication($user);
    $application->forceFill(['created_at' => now()->subMonths($monthsAgo)])->save();
    $application->emails()->create(['to' => 'jobs@nordwind.example', 'subject' => 'Bewerbung', 'body' => 'Sehr geehrte Damen und Herren', 'attachments' => []])
        ->forceFill(['created_at' => now()->subMonths($monthsAgo)])->save();
    $application->receivedEmails()->forceCreate(['message_id' => "reply-{$application->id}@nordwind.example", 'from_address' => 'jobs@nordwind.example', 'from_name' => '', 'subject' => 'Ihre Bewerbung', 'body' => 'Vielen Dank', 'matched_by' => 'subject', 'received_at' => now()->subMonths($monthsAgo)]);

    return $application;
}

it('deletes emails and sent document copies after twelve months, and import drafts after thirty days', function (): void {
    $user = candidate();
    $old = applicationFrom($user, 13);
    $recent = applicationFrom($user, 11);
    $profile = $user->careerProfile();
    $oldImport = ProfileImport::query()->forceCreate(['profile_id' => $profile->id, 'source' => 'cv', 'filename' => 'cv.pdf', 'status' => ProfileImport::READY, 'data' => []]);
    $oldImport->forceFill(['created_at' => now()->subDays(31)])->save();
    $newImport = ProfileImport::query()->forceCreate(['profile_id' => User::factory()->create()->careerProfile()->id, 'source' => 'cv', 'filename' => 'cv.pdf', 'status' => ProfileImport::READY, 'data' => []]);

    $this->artisan('careercraft:prune')
        ->expectsOutput('Deleted 2 emails, the document copies of 1 applications and 1 import drafts.')
        ->assertSuccessful();

    $old->refresh();
    expect($old->emails()->count())->toBe(0)
        ->and($old->receivedEmails()->count())->toBe(0)
        ->and([$old->cv_path, $old->letter_path])->toBe([null, null])
        ->and($old->cv_name)->toBe('Design roles, version 2')
        ->and(Storage::disk('local')->allFiles(Application::directory($old->id)))->toBe([])
        ->and($recent->emails()->count())->toBe(1)
        ->and($recent->receivedEmails()->count())->toBe(1)
        ->and($recent->refresh()->cv_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists((string) $recent->cv_path))->toBeTrue()
        ->and(ProfileImport::query()->pluck('id')->all())->toBe([$newImport->id]);
});

it('runs every night', function (): void {
    $this->artisan('schedule:list')->expectsOutputToContain('careercraft:prune');
});

it('tells people how long their data is kept', function (): void {
    $this->actingAs(User::factory()->create())->get(route('settings'))->assertOk()
        ->assertSee('are deleted after 12 months. CV and LinkedIn import drafts go after 30 days.', false);
});

it('prunes every expired application, however many there are', function (): void {
    $user = User::factory()->create();
    $old = now()->subMonths(13);
    $rows = [];
    for ($i = 0; $i < 1001; $i++) {
        $rows[] = ['user_id' => $user->id, 'title' => "Role {$i}", 'company' => 'Nordwind Logistik', 'status' => 'applied', 'position' => $i, 'cv_path' => "applications/{$i}/cv.pdf", 'cv_name' => 'Design roles', 'created_at' => $old, 'updated_at' => $old];
    }
    Application::query()->insert($rows);

    expect(Retention::prune()['documents'])->toBe(1001)
        ->and(Application::query()->whereNotNull('cv_path')->count())->toBe(0);
});
