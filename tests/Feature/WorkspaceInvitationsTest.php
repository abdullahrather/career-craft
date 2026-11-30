<?php

declare(strict_types=1);

use App\Admin\Access;
use App\Filament\Resources\Workspaces\Pages\EditWorkspace;
use App\Filament\Resources\Workspaces\Pages\ListWorkspaces;
use App\Livewire\Settings\WorkspaceMembership;
use App\Livewire\Workspace\Manage;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Notifications\WorkspaceInvited;
use App\Workspaces\Coaching;
use Filament\Facades\Filament;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/** An owner with a workspace, signed in. */
function ownerOf(string $name = 'Kompass Karriereberatung'): User
{
    $owner = User::factory()->create(['name' => 'Nora Owner']);
    Workspace::start($owner, $name);
    test()->actingAs($owner);

    return $owner;
}

/** Sends an invitation from $owner's workspace and returns the link's token, as the email holds it. */
function invitationToken(User $owner, string $email, string $role): string
{
    $workspace = Coaching::workspaceOf($owner);
    assert($workspace instanceof Workspace);
    $token = null;
    Notification::fake();
    $workspace->invite($owner, $email, $role);
    Notification::assertSentTo(new AnonymousNotifiable, WorkspaceInvited::class, function (WorkspaceInvited $mail) use (&$token): bool {
        $token = $mail->token;

        return true;
    });
    assert(is_string($token));

    return $token;
}

beforeEach(fn () => Notification::fake());

describe('Inviting people who already have an account as candidates', function (): void {
    it('sends an invitation instead of making an account, saying what accepting allows', function (): void {
        $existing = User::factory()->create(['email' => 'lena@example.com', 'locale' => 'de']);
        ownerOf();

        Livewire::test(Manage::class)->set('name', 'Lena')->set('email', 'Lena@Example.com')->call('add')
            ->assertHasNoErrors()
            ->assertSee('lena@example.com already has an account, so they got an invitation.')
            ->assertSee('Waiting for an answer');

        $invitation = WorkspaceInvitation::query()->sole();
        expect($invitation->role)->toBe(Workspace::CANDIDATE)
            ->and($invitation->email)->toBe('lena@example.com')
            ->and($invitation->token_hash)->toHaveLength(64)
            ->and(Coaching::workspaceOf(auth()->user())?->candidates()->count())->toBe(0);
        Notification::assertSentOnDemand(WorkspaceInvited::class, function (WorkspaceInvited $mail, array $channels, AnonymousNotifiable $notifiable) use ($existing): bool {
            $html = (string) $mail->toMail($notifiable)->render();

            return $notifiable->routes['mail'] === $existing->email
                && $mail->locale === 'de'
                && str_contains($html, route('invitations.show', ['token' => $mail->token]));
        });
    });

    it('lets the person accept, after which the coaches may open their account', function (): void {
        $owner = ownerOf();
        $lena = User::factory()->create(['email' => 'lena@example.com']);
        $token = invitationToken($owner, 'lena@example.com', Workspace::CANDIDATE);

        $this->actingAs($lena)->get(route('invitations.show', ['token' => $token]))->assertOk()
            ->assertSee('Join Kompass Karriereberatung')
            ->assertSee('the workspace&#039;s coaches can open your account', false);
        $this->post(route('invitations.accept', ['token' => $token]))->assertRedirect(route('settings').'#workspace-settings');

        expect(Coaching::workspaceOf($owner)?->candidates()->pluck('users.id')->all())->toBe([$lena->id])
            ->and(WorkspaceInvitation::query()->count())->toBe(0);
        $this->get(route('settings'))->assertSee('Kompass Karriereberatung looks after your account.')->assertSee('Nora Owner');

        $this->actingAs($owner)->post(route('coaching.open', ['candidate' => $lena->id]))->assertRedirect(route('dashboard'));
    });

    it('lets the person decline, and works only for the address it was sent to', function (): void {
        $owner = ownerOf();
        $token = invitationToken($owner, 'lena@example.com', Workspace::CANDIDATE);
        $someoneElse = User::factory()->create(['email' => 'tom@example.com']);

        $this->actingAs($someoneElse)->get(route('invitations.show', ['token' => $token]))->assertSee('This invitation is for lena@example.com.');
        $this->post(route('invitations.accept', ['token' => $token]))->assertForbidden();
        $this->post(route('invitations.decline', ['token' => $token]))->assertNotFound();

        $lena = User::factory()->create(['email' => 'lena@example.com']);
        $this->actingAs($lena)->post(route('invitations.decline', ['token' => $token]))->assertRedirect(route('dashboard'));
        expect(WorkspaceInvitation::query()->count())->toBe(0)
            ->and(Coaching::workspaceOf($owner)?->candidates()->count())->toBe(0);
        $this->get(route('invitations.show', ['token' => $token]))->assertSee('This invitation no longer works');
    });

    it('runs out after a week, and asks to sign in first', function (): void {
        $owner = ownerOf();
        $token = invitationToken($owner, 'lena@example.com', Workspace::CANDIDATE);
        auth()->logout();

        $this->get(route('invitations.show', ['token' => $token]))->assertRedirect(route('login'));

        $lena = User::factory()->create(['email' => 'lena@example.com']);
        $this->travel(WorkspaceInvitation::DAYS + 1)->days();
        $this->actingAs($lena)->get(route('invitations.show', ['token' => $token]))->assertSee('This invitation no longer works');
        $this->post(route('invitations.accept', ['token' => $token]))->assertNotFound();
    });

    it('keeps a person to one workspace, and team accounts out of being candidates', function (): void {
        $owner = ownerOf();
        $inOther = User::factory()->create(['email' => 'busy@example.com']);
        Workspace::start($inOther, 'Elsewhere');
        $staff = User::factory()->create(['email' => 'staff@example.com']);
        $staff->assignRole(Access::SUPPORT);

        $busyToken = invitationToken($owner, 'busy@example.com', Workspace::CANDIDATE);
        $staffToken = invitationToken($owner, 'staff@example.com', Workspace::CANDIDATE);

        $this->actingAs($inOther)->get(route('invitations.show', ['token' => $busyToken]))->assertSee('Your account already belongs to a workspace.');
        $this->post(route('invitations.accept', ['token' => $busyToken]))->assertForbidden();
        $this->actingAs($staff)->get(route('invitations.show', ['token' => $staffToken]))->assertSee('Accounts on the CareerCraft team can&#039;t be candidates', false);
        $this->post(route('invitations.accept', ['token' => $staffToken]))->assertForbidden();
        expect(Coaching::workspaceOf($owner)?->candidates()->count())->toBe(0);
    });

    it('never opens a team account, even one that became a candidate before joining the team', function (): void {
        $owner = ownerOf();
        $lena = candidateFor($owner);
        $lena->assignRole(Access::SUPPORT);

        $this->actingAs($owner)->post(route('coaching.open', ['candidate' => $lena->id]))->assertForbidden();
    });

    it('limits how many invitations a coach sends in an hour', function (): void {
        ownerOf();
        $form = Livewire::test(Manage::class);
        foreach (range(1, Manage::INVITES_PER_HOUR) as $i) {
            User::factory()->create(['email' => "person{$i}@example.com"]);
            $form->set('name', "Person {$i}")->set('email', "person{$i}@example.com")->call('add')->assertHasNoErrors();
        }
        User::factory()->create(['email' => 'one-more@example.com']);

        $form->set('name', 'One more')->set('email', 'one-more@example.com')->call('add')->assertHasErrors('email');
        expect(WorkspaceInvitation::query()->count())->toBe(Manage::INVITES_PER_HOUR);
    });
});

describe('Coaches and seats', function (): void {
    it('lets the owner invite colleagues up to the seats, counting invitations not yet answered', function (): void {
        ownerOf();
        $form = Livewire::test(Manage::class)->assertSee('1 of 3 seats');

        $form->set('coachEmail', 'ida@example.com')->call('inviteCoach')->assertHasNoErrors()->assertSee('Invitation sent to ida@example.com.');
        $form->set('coachEmail', 'max@example.com')->call('inviteCoach')->assertHasNoErrors()->assertSee('3 of 3 seats');
        $form->set('coachEmail', 'eva@example.com')->call('inviteCoach')->assertHasErrors('coachEmail')->assertSee('All 3 seats are taken.');

        $form->call('withdraw', WorkspaceInvitation::query()->where('email', 'max@example.com')->value('id'))->assertSee('2 of 3 seats');
        $form->set('coachEmail', 'eva@example.com')->call('inviteCoach')->assertHasNoErrors();
        expect(WorkspaceInvitation::query()->where('role', Workspace::COACH)->pluck('email')->sort()->values()->all())->toBe(['eva@example.com', 'ida@example.com']);
    });

    it('makes the colleague a coach who opens candidates too, and can leave', function (): void {
        $owner = ownerOf();
        $lena = candidateFor($owner);
        $ida = User::factory()->create(['email' => 'ida@example.com']);
        $token = invitationToken($owner, 'ida@example.com', Workspace::COACH);

        $this->actingAs($ida)->post(route('invitations.accept', ['token' => $token]))->assertRedirect(route('workspace'));
        expect(Coaching::workspaceOf($ida)?->is(Coaching::workspaceOf($owner)))->toBeTrue();
        $this->post(route('coaching.open', ['candidate' => $lena->id]))->assertRedirect(route('dashboard'));
        $this->post(route('coaching.back'));

        Livewire::test(Manage::class)->assertDontSee('Invite a colleague as a coach')->call('inviteCoach')->assertForbidden();
        Livewire::test(Manage::class)->call('leave')->assertRedirect(route('dashboard'));
        expect(Coaching::workspaceOf($ida))->toBeNull();
    });

    it('lets only the owner remove coaches, and never the owner', function (): void {
        $owner = ownerOf();
        $ida = User::factory()->create(['email' => 'ida@example.com']);
        Workspace::accept(WorkspaceInvitation::findByToken(invitationToken($owner, 'ida@example.com', Workspace::COACH)), $ida);

        $this->actingAs($ida);
        Livewire::test(Manage::class)->call('removeCoach', $owner->id)->assertForbidden();
        $this->actingAs($owner);
        Livewire::test(Manage::class)->call('removeCoach', $owner->id)->call('leave')->assertForbidden();
        expect(Coaching::workspaceOf($owner))->not->toBeNull();

        Livewire::test(Manage::class)->call('removeCoach', $ida->id);
        expect(Coaching::workspaceOf($ida))->toBeNull();
    });

    it('has its seats set in the admin panel', function (): void {
        $owner = ownerOf();
        $workspace = Coaching::workspaceOf($owner);
        $admin = User::factory()->create();
        $admin->assignRole(Access::ADMIN);
        $this->actingAs($admin);
        Filament::setCurrentPanel('admin');

        Livewire::test(ListWorkspaces::class)->assertCanSeeTableRecords([$workspace])->assertSee('1 of 3 seats')->assertSee($owner->email);
        Livewire::test(EditWorkspace::class, ['record' => $workspace?->getRouteKey()])->fillForm(['seats' => 5])->call('save')->assertHasNoFormErrors();
        expect($workspace?->fresh()?->seats)->toBe(5);
    });
});

describe('Leaving and removing', function (): void {
    it('lets a candidate leave from Settings, after which the coaches can\'t open the account', function (): void {
        $owner = ownerOf();
        $lena = candidateFor($owner);

        Livewire::actingAs($lena)->test(WorkspaceMembership::class)->assertSee('Kompass Karriereberatung looks after your account.')->call('leave')->assertSee('Coaching others?');
        $this->actingAs($owner)->post(route('coaching.open', ['candidate' => $lena->id]))->assertForbidden();
        expect(User::query()->whereKey($lena->id)->exists())->toBeTrue();
    });

    it('lets a coach take a candidate out of the workspace, keeping the account', function (): void {
        $owner = ownerOf();
        $lena = candidateFor($owner);

        Livewire::test(Manage::class)->call('removeCandidate', $lena->id)->assertSee('No candidates yet.');
        $this->post(route('coaching.open', ['candidate' => $lena->id]))->assertForbidden();
        expect(User::query()->whereKey($lena->id)->exists())->toBeTrue();
    });

    it('keeps invitations out of reach while a coach works in a candidate\'s account', function (): void {
        $owner = ownerOf();
        $lena = candidateFor($owner);
        $token = invitationToken($owner, 'unused@example.com', Workspace::CANDIDATE);
        $this->actingAs($owner)->post(route('coaching.open', ['candidate' => $lena->id]));

        $this->get(route('invitations.show', ['token' => $token]))->assertForbidden();
        $this->post(route('invitations.accept', ['token' => $token]))->assertForbidden();
    });
});

function candidateFor(User $owner): User
{
    $workspace = Coaching::workspaceOf($owner);
    assert($workspace instanceof Workspace);

    return $workspace->addCandidate('Lena Fischer', 'lena.fischer@example.com', 'en');
}
