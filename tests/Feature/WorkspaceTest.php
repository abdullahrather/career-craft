<?php

declare(strict_types=1);

use App\Admin\Presence;
use App\Http\Controllers\ImpersonationController;
use App\Livewire\Settings\Extension;
use App\Livewire\Settings\RedeemCode;
use App\Livewire\Workspace\Manage;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Workspace;
use App\Workspaces\Coaching;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/** A career coach with a workspace, signed in. */
function coachWithWorkspace(string $name = 'Nora Coach'): User
{
    $coach = User::factory()->create(['name' => $name]);
    Workspace::start($coach, 'Kompass Karriereberatung');
    test()->actingAs($coach);

    return $coach;
}

function candidateOf(User $coach, string $name = 'Lena Fischer', string $email = 'lena.fischer@example.com'): User
{
    $workspace = Coaching::workspaceOf($coach);
    assert($workspace instanceof Workspace);

    return $workspace->addCandidate($name, $email, 'en');
}

describe('Starting a workspace', function (): void {
    it('lets anyone start one, which then gets its own place in the sidebar', function (): void {
        $user = candidate();
        $this->actingAs($user)->get(route('dashboard'))->assertDontSee(route('workspace'));
        $this->get(route('settings'))->assertSee(route('workspace'));

        Livewire::test(Manage::class)->assertSee('Start a workspace')
            ->set('workspaceName', ' Kompass Karriereberatung ')
            ->call('start')
            ->assertSee('Kompass Karriereberatung')
            ->assertSee('No candidates yet.');

        expect(Coaching::workspaceOf($user)?->name)->toBe('Kompass Karriereberatung')
            ->and(DB::table('workspace_members')->value('role'))->toBe(Workspace::OWNER);
        $this->get(route('dashboard'))->assertSee(route('workspace'));
    });

    it('needs a name, and gives each person one workspace', function (): void {
        Livewire::actingAs(candidate())->test(Manage::class)->set('workspaceName', '')->call('start')->assertHasErrors(['workspaceName' => 'required']);

        coachWithWorkspace();
        Livewire::test(Manage::class)->set('workspaceName', 'A second one')->call('start')->assertForbidden();
        expect(Workspace::query()->count())->toBe(1);
    });
});

describe('Adding candidates', function (): void {
    it('makes an account the workspace looks after, with an unconfirmed address and no emails', function (): void {
        Notification::fake();
        Mail::fake();
        coachWithWorkspace();
        app()->setLocale('de');

        Livewire::test(Manage::class)
            ->set('name', 'Lena Fischer')
            ->set('email', ' Lena.Fischer@Example.com ')
            ->call('add')
            ->assertHasNoErrors()
            ->assertSee('Lena Fischer')
            ->assertSet('email', '');

        $candidate = User::query()->where('email', 'lena.fischer@example.com')->sole();
        expect($candidate->email_verified_at)->toBeNull()
            ->and($candidate->locale)->toBe('de')
            ->and(Hash::check('', $candidate->password))->toBeFalse()
            ->and(Coaching::workspaceOf(auth()->user())?->candidates()->pluck('users.id')->all())->toBe([$candidate->id]);
        Notification::assertNothingSent();
        Mail::assertNothingOutgoing();
    });

    it('lists the candidates with how far each one is', function (): void {
        $coach = coachWithWorkspace();
        $lena = candidateOf($coach);
        resumeFor($lena);
        recordedApplication($lena);
        recordedApplication($lena);
        candidateOf($coach, 'Jonas Weber', 'jonas.weber@example.com');

        Livewire::test(Manage::class)
            ->assertSeeInOrder(['Jonas Weber', 'jonas.weber@example.com', 'No CVs', 'Lena Fischer', '1 CV', '2 applications']);
    });

    it('shows each candidate with their initials, the seats as a meter, and removal held to confirm', function (): void {
        $coach = coachWithWorkspace();
        $lena = candidateOf($coach);

        $html = Livewire::test(Manage::class)->html();

        expect($html)->toMatch('/<span class="avatar avatar-[a-z]+" aria-hidden="true">LF<\/span>/')
            ->toContain('role="meter" aria-label="Seats used" aria-valuemin="0" aria-valuemax="'.Workspace::query()->sole()->seats.'" aria-valuenow="1"')
            ->toContain('wire:click="removeCandidate('.$lena->id.')" data-hold="Take Lena Fischer out of the workspace?')
            ->not->toContain('wire:confirm="Take Lena Fischer');
    });

    it('lets the person take the account over with "Forgot your password?"', function (): void {
        Notification::fake();
        $lena = candidateOf(coachWithWorkspace());
        auth()->logout();

        $this->post(route('password.email'), ['email' => $lena->email])->assertSessionHasNoErrors();
        Notification::assertSentTo($lena, ResetPassword::class);
    });
});

describe('Working in a candidate\'s account', function (): void {
    it('opens the account with a banner and the way back, logged both ways', function (): void {
        $coach = coachWithWorkspace();
        $lena = candidateOf($coach);

        $this->post(route('coaching.open', ['candidate' => $lena->id]))->assertRedirect(route('dashboard'));
        expect(auth()->id())->toBe($lena->id)
            ->and(session(Coaching::SESSION_KEY))->toBe($coach->id);
        // The address is unconfirmed, but the coach works in the account all the same.
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('You are working in Lena Fischer&#039;s account.', false)
            ->assertSee(route('coaching.back'))
            ->assertDontSee(route('settings'));
        $this->get(route('resumes'))->assertOk();

        $this->post(route('coaching.back'))->assertRedirect(route('workspace'));
        expect(auth()->id())->toBe($coach->id)
            ->and(session()->has(Coaching::SESSION_KEY))->toBeFalse();

        $log = AuditLog::query()->orderBy('id')->get();
        expect($log->pluck('action')->all())->toBe([AuditLog::COACHING_STARTED, AuditLog::COACHING_STOPPED])
            ->and($log->pluck('actor_id')->unique()->all())->toBe([$coach->id])
            ->and($log->pluck('subject_id')->unique()->all())->toBe([$lena->id])
            ->and($log->first()?->details)->toBe(['workspace' => 'Kompass Karriereberatung']);
    });

    it('only opens the workspace\'s own candidates', function (): void {
        $other = User::factory()->create();
        $theirs = candidateOf(tap($other, fn (User $user) => Workspace::start($user, 'Elsewhere')), 'Tom Berg', 'tom.berg@example.com');
        $stranger = candidate();
        coachWithWorkspace();

        $this->post(route('coaching.open', ['candidate' => $theirs->id]))->assertForbidden();
        $this->post(route('coaching.open', ['candidate' => $stranger->id]))->assertForbidden();
        $this->actingAs(candidate())->post(route('coaching.open', ['candidate' => $theirs->id]))->assertForbidden();
        expect(AuditLog::query()->count())->toBe(0);
    });

    it('opens no account while already in one, or while an admin is signed in as someone', function (): void {
        $coach = coachWithWorkspace();
        $lena = candidateOf($coach);

        $this->withSession([Coaching::SESSION_KEY => 99])->post(route('coaching.open', ['candidate' => $lena->id]))->assertForbidden();
        $this->withSession([Coaching::SESSION_KEY => null, ImpersonationController::SESSION_KEY => 1])->post(route('coaching.open', ['candidate' => $lena->id]))->assertForbidden();
        expect(auth()->id())->toBe($coach->id);
    });

    it('keeps the candidate\'s account settings, password, plan and email confirmation out of reach', function (): void {
        $coach = coachWithWorkspace();
        $lena = candidateOf($coach);
        $this->post(route('coaching.open', ['candidate' => $lena->id]));

        $this->get(route('settings'))->assertForbidden();
        $this->put('/user/password', ['current_password' => 'x', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])->assertForbidden();
        $this->post(route('password.set'), ['password' => 'new-password-1'])->assertForbidden();
        $this->post(route('billing.checkout', ['plan' => 'pro']))->assertForbidden();
        $this->get(route('redeem'))->assertForbidden();
        $this->post(route('verification.send'))->assertForbidden();
    });

    it('refuses the candidate\'s settings components, even replayed from the coach\'s own page', function (): void {
        $coach = coachWithWorkspace();
        $lena = candidateOf($coach);
        // Loaded on the coach's own Settings page, then sent again from inside Lena's account.
        $extension = Livewire::test(Extension::class);
        $redeem = Livewire::test(RedeemCode::class);
        $this->actingAs($lena)->withSession([Coaching::SESSION_KEY => $coach->id]);

        $extension->call('create')->assertForbidden();
        $redeem->call('redeem')->assertForbidden();
        expect($lena->tokens()->count())->toBe(0);
        Livewire::test(Extension::class)->assertForbidden();
    });

    it('starts no workspace and adds no candidates for the candidate\'s account', function (): void {
        $coach = coachWithWorkspace();
        $lena = candidateOf($coach);
        $this->post(route('coaching.open', ['candidate' => $lena->id]));

        $this->get(route('workspace'))->assertForbidden();
        Livewire::test(Manage::class)->assertForbidden();
        expect(Coaching::workspaceOf($lena))->toBeNull()
            ->and(Workspace::query()->count())->toBe(1);

        // Livewire doesn't render the forbidden page, so its actions are checked directly too.
        $this->withSession([Coaching::SESSION_KEY => null])->actingAs($coach);
        $form = Livewire::test(Manage::class)->set('name', 'Smuggled')->set('email', 'smuggled@example.com');
        session()->put(Coaching::SESSION_KEY, $coach->id);
        $form->call('add')->assertForbidden();
        expect(User::query()->where('email', 'smuggled@example.com')->exists())->toBeFalse();

        session()->forget(Coaching::SESSION_KEY);
        $this->actingAs($lena)->withSession([Coaching::SESSION_KEY => $coach->id])->post(route('coaching.back'))->assertRedirect(route('workspace'));
    });

    it('doesn\'t count the coach as the candidate using the app', function (): void {
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'test-key']);
        $coach = coachWithWorkspace();
        $lena = candidateOf($coach);
        $this->post(route('coaching.open', ['candidate' => $lena->id]));
        $this->get(route('dashboard'))->assertOk();

        expect(DB::table('activity_days')->where('user_id', $lena->id)->exists())->toBeFalse()
            ->and(Presence::joins())->toBeFalse();
    });

    it('still asks people who signed in themselves to confirm their address', function (): void {
        $lena = candidateOf(coachWithWorkspace());

        $this->actingAs($lena)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    });
});
