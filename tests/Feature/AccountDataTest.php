<?php

declare(strict_types=1);

use App\Admin\Access;
use App\Http\Controllers\ImpersonationController;
use App\Models\AuditLog;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Models\Workspace;
use App\Workspaces\Coaching;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;

/** Stands in for Stripe: records each request, and answers a customer deletion (or that it's down, or the customer is gone). */
function accountStripe(bool $down = false, bool $missing = false): object
{
    $stripe = new class($down, $missing) implements ClientInterface
    {
        /** @var list<array{0: string, 1: string}> */
        public array $requests = [];

        public function __construct(private readonly bool $down, private readonly bool $missing) {}

        public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
        {
            $path = (string) parse_url($absUrl, PHP_URL_PATH);
            $this->requests[] = [$method, $path];

            return match (true) {
                $this->down => [json_encode(['error' => ['type' => 'api_error', 'message' => 'Stripe is having a moment']]), 500, []],
                $this->missing => [json_encode(['error' => ['type' => 'invalid_request_error', 'code' => 'resource_missing', 'message' => 'No such customer']]), 404, []],
                default => [json_encode(['id' => basename($path), 'object' => 'customer', 'deleted' => true]), 200, []],
            };
        }
    };
    ApiRequestor::setHttpClient($stripe);

    return $stripe;
}

/** A fictional candidate with something in most corners of the account, and files on the fake disk. */
function fullAccount(): User
{
    $user = candidate();
    $user->forceFill(['two_factor_secret' => encrypt('two-factor-secret')])->save();
    $user->careerProfile()->forceFill(['photo_path' => 'photos/lena.jpg'])->save();
    Storage::disk('local')->put('photos/lena.jpg', 'jpeg bytes');
    $version = savedVersion($user);
    Storage::disk('local')->put(ResumeVersion::directory($version->resume_id).'/1.pdf', '%PDF-1.7 version');
    $application = recordedApplication($user);
    $application->notes()->create(['body' => 'Called Maren, the interview is on Thursday.']);
    mailAccountFor($user, ['password' => 'smtp-secret']);
    $user->createToken('extension');
    DB::table('sessions')->insert(['id' => 'session-secret-id', 'user_id' => $user->id, 'ip_address' => '203.0.113.9', 'user_agent' => 'Firefox/130', 'payload' => 'payload-secret', 'last_activity' => now()->timestamp]);

    return $user;
}

/** @return array<string, string> the ZIP's files by name */
function exportedFiles(User $user): array
{
    $response = test()->actingAs($user)->get(route('account.export'))->assertOk()->assertHeader('Content-Type', 'application/zip');
    $path = $response->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive;
    $zip->open($path);
    $files = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string) $zip->getNameIndex($i);
        $files[$name] = (string) $zip->getFromIndex($i);
    }
    $zip->close();

    // The temporary file is gone once the download is sent.
    ob_start();
    $response->baseResponse->sendContent();
    ob_end_clean();
    expect(file_exists($path))->toBeFalse();

    return $files;
}

beforeEach(function (): void {
    Storage::fake('local');
});

afterEach(fn () => ApiRequestor::setHttpClient(null));

it('shows the data section in the settings', function (): void {
    $user = User::factory()->create(['email' => 'lena@example.com']);

    $this->actingAs($user)->get(route('settings'))->assertOk()
        ->assertSeeInOrder(['Your data', 'Download your data', 'Delete your account', 'Type lena@example.com to confirm', 'Delete my account']);
});

describe('Downloading your data', function (): void {
    it('has the account’s rows from every table, nested ones too, and its files', function (): void {
        $user = fullAccount();

        $files = exportedFiles($user);
        $json = fn (string $table): array => json_decode($files["data/{$table}.json"], true);

        expect($json('users')[0]['email'])->toBe($user->email)
            ->and(array_column($json('experiences'), 'employer'))->toBe(['Hafenblick Studio'])
            ->and(array_column($json('application_notes'), 'body'))->toBe(['Called Maren, the interview is on Thursday.'])
            ->and(array_column($json('resume_versions'), 'text'))->toBe(['Lena Brandt'])
            ->and($json('resumes')[0]['settings'])->toBeArray()
            ->and(array_column($json('personal_access_tokens'), 'name'))->toBe(['extension'])
            ->and($json('sessions'))->toBe([['ip_address' => '203.0.113.9', 'user_agent' => 'Firefox/130', 'last_activity' => $json('sessions')[0]['last_activity']]])
            ->and($files['files/photos/lena.jpg'])->toBe('jpeg bytes')
            ->and($files)->toHaveKeys(['files/applications/'.$user->applications()->value('id').'/cv.pdf', 'files/resume-versions/'.$user->resumes()->value('id').'/1.pdf']);
    });

    it('leaves out passwords, tokens, secrets and session ids', function (): void {
        $user = fullAccount();
        $token = $user->tokens()->value('token');

        $all = implode("\n", exportedFiles($user));

        expect($all)->not->toContain($user->password)
            ->not->toContain((string) $user->two_factor_secret)
            ->not->toContain('smtp-secret')
            ->not->toContain((string) DB::table('mail_accounts')->value('password'))
            ->not->toContain($token)
            ->not->toContain('session-secret-id')
            ->not->toContain('payload-secret');
    });

    it('has nothing of anyone else', function (): void {
        $user = fullAccount();
        $other = User::factory()->create(['email' => 'jonas@example.com']);
        recordedApplication($other, ['company' => 'Elbwerk Systems']);

        $all = implode("\n", exportedFiles($user));

        expect($all)->not->toContain('jonas@example.com')->not->toContain('Elbwerk Systems');
    });

    it('is refused to a coach in the account and to an admin signed in as the person', function (): void {
        $user = fullAccount();

        $this->actingAs($user)->withSession([Coaching::SESSION_KEY => 99])->get(route('account.export'))->assertForbidden();
        $this->actingAs($user)->withSession([Coaching::SESSION_KEY => null, ImpersonationController::SESSION_KEY => 1])->get(route('account.export'))->assertForbidden();
    });
});

describe('Deleting the account', function (): void {
    it('needs the email address typed exactly', function (): void {
        $user = fullAccount();

        $this->actingAs($user)->from(route('settings'))->delete(route('account.destroy'), ['confirm_email' => 'someone@example.com'])
            ->assertRedirect(route('settings'))->assertSessionHasErrors('confirm_email', errorBag: 'deleteAccount');

        expect(User::query()->find($user->id))->not->toBeNull();
    });

    it('removes the account, its rows and files, sessions, tokens and roles, and signs out', function (): void {
        $user = fullAccount();
        $user->assignRole(Role::findOrCreate(Access::ADMIN));
        $other = User::factory()->create();
        recordedApplication($other);
        $applicationId = $user->applications()->value('id');
        $resumeId = $user->resumes()->value('id');

        $this->actingAs($user)->delete(route('account.destroy'), ['confirm_email' => ' '.strtoupper($user->email).' '])
            ->assertRedirect(route('home'))->assertSessionHas('status', 'Your account and all its data have been deleted.');

        $this->assertGuest();
        expect(User::query()->find($user->id))->toBeNull()
            ->and(DB::table('profiles')->where('user_id', $user->id)->exists())->toBeFalse()
            ->and(DB::table('application_notes')->where('application_id', $applicationId)->exists())->toBeFalse()
            ->and(DB::table('mail_accounts')->where('user_id', $user->id)->exists())->toBeFalse()
            ->and(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeFalse()
            ->and(DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->exists())->toBeFalse()
            ->and(DB::table('model_has_roles')->where('model_id', $user->id)->exists())->toBeFalse()
            ->and(Storage::disk('local')->exists('photos/lena.jpg'))->toBeFalse()
            ->and(Storage::disk('local')->allFiles("applications/{$applicationId}"))->toBe([])
            ->and(Storage::disk('local')->allFiles("resume-versions/{$resumeId}"))->toBe([])
            ->and($other->applications()->count())->toBe(1)
            ->and(Storage::disk('local')->allFiles('applications/'.$other->applications()->value('id')))->not->toBe([]);
        $entry = AuditLog::query()->where('action', 'account.deleted')->sole();
        expect($entry->subject_id)->toBe($user->id)->and($entry->actor_id)->toBeNull()->and($entry->details)->toBe([]);
    });

    it('deletes the customer at Stripe, which ends a subscription', function (): void {
        config(['cashier.secret' => 'sk_test_fake']);
        $stripe = accountStripe();
        $user = fullAccount();
        $user->forceFill(['stripe_id' => 'cus_lena'])->save();
        DB::table('subscriptions')->insert(['user_id' => $user->id, 'type' => 'default', 'stripe_id' => 'sub_lena', 'stripe_status' => 'active', 'stripe_price' => 'price_pro', 'quantity' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user)->delete(route('account.destroy'), ['confirm_email' => $user->email])->assertRedirect(route('home'));

        expect($stripe->requests)->toBe([['delete', '/v1/customers/cus_lena']])
            ->and(DB::table('subscriptions')->where('stripe_id', 'sub_lena')->exists())->toBeFalse();
    });

    it('still deletes the account when the customer is already gone at Stripe', function (): void {
        config(['cashier.secret' => 'sk_test_fake']);
        accountStripe(missing: true);
        $user = fullAccount();
        $user->forceFill(['stripe_id' => 'cus_gone'])->save();

        $this->actingAs($user)->delete(route('account.destroy'), ['confirm_email' => $user->email])->assertRedirect(route('home'));

        expect(User::query()->find($user->id))->toBeNull();
    });

    it('deletes nothing when Stripe can’t be reached', function (): void {
        config(['cashier.secret' => 'sk_test_fake']);
        accountStripe(down: true);
        $user = fullAccount();
        $user->forceFill(['stripe_id' => 'cus_lena'])->save();

        $this->actingAs($user)->from(route('settings'))->delete(route('account.destroy'), ['confirm_email' => $user->email])
            ->assertRedirect(route('settings'))->assertSessionHas('error');

        $this->assertAuthenticatedAs($user);
        expect(User::query()->find($user->id))->not->toBeNull()->and(Storage::disk('local')->exists('photos/lena.jpg'))->toBeTrue();
    });

    it('hands the workspace to its longest-serving coach when others coach in it', function (): void {
        $owner = User::factory()->create();
        $workspace = Workspace::start($owner, 'Karriere Nord');
        $workspace->forceFill(['logo_path' => 'workspace-logos/nord.png'])->save();
        Storage::disk('local')->put('workspace-logos/nord.png', 'png bytes');
        $first = User::factory()->create();
        $later = User::factory()->create();
        $workspace->members()->attach($first->id, ['role' => Workspace::COACH, 'created_at' => now()->subMonth()]);
        $workspace->members()->attach($later->id, ['role' => Workspace::COACH, 'created_at' => now()->subWeek()]);
        $candidate = User::factory()->create();
        $workspace->candidates()->attach($candidate->id, ['created_at' => now()]);

        $this->actingAs($owner)->delete(route('account.destroy'), ['confirm_email' => $owner->email])->assertRedirect(route('home'));

        $roles = $workspace->members()->pluck('workspace_members.role', 'users.id')->all();
        expect(Workspace::query()->find($workspace->id))->not->toBeNull()
            ->and($roles)->toBe([$first->id => Workspace::OWNER, $later->id => Workspace::COACH])
            ->and($workspace->candidates()->pluck('users.id')->all())->toBe([$candidate->id])
            ->and(Storage::disk('local')->exists('workspace-logos/nord.png'))->toBeTrue();
    });

    it('takes the workspace the person runs alone with it, and leaves its candidates’ accounts alone', function (): void {
        $coach = User::factory()->create();
        $workspace = Workspace::start($coach, 'Karriere Nord');
        $workspace->forceFill(['logo_path' => 'workspace-logos/nord.png'])->save();
        Storage::disk('local')->put('workspace-logos/nord.png', 'png bytes');
        $candidate = User::factory()->create();
        $workspace->candidates()->attach($candidate->id, ['created_at' => now()]);

        $this->actingAs($coach)->delete(route('account.destroy'), ['confirm_email' => $coach->email])->assertRedirect(route('home'));

        expect(Workspace::query()->find($workspace->id))->toBeNull()
            ->and(Storage::disk('local')->exists('workspace-logos/nord.png'))->toBeFalse()
            ->and(User::query()->find($candidate->id))->not->toBeNull();
    });

    it('is refused to a coach in the account and to an admin signed in as the person', function (): void {
        $user = fullAccount();

        $this->actingAs($user)->withSession([Coaching::SESSION_KEY => 99])->delete(route('account.destroy'), ['confirm_email' => $user->email])->assertForbidden();
        $this->actingAs($user)->withSession([Coaching::SESSION_KEY => null, ImpersonationController::SESSION_KEY => 1])->delete(route('account.destroy'), ['confirm_email' => $user->email])->assertForbidden();

        expect(User::query()->find($user->id))->not->toBeNull();
    });
});
