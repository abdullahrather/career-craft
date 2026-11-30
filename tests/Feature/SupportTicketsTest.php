<?php

declare(strict_types=1);

use App\Admin\Access;
use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Resources\SupportTickets\Pages\ListSupportTickets;
use App\Filament\Resources\SupportTickets\Pages\ViewSupportTicket;
use App\Livewire\Support\Thread;
use App\Livewire\Support\Tickets;
use App\Models\AuditLog;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\TicketAnswered;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketWaiting;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Someone on the team with a role, signed in to the admin panel. */
function onTicketTeam(string $role = Access::SUPPORT, string $name = 'Sven Support'): User
{
    $member = User::factory()->create(['name' => $name]);
    $member->assignRole($role);
    test()->actingAs($member);
    Filament::setCurrentPanel('admin');

    return $member;
}

function ticketFrom(User $user, string $subject = 'The PDF export is empty', string $body = 'I clicked Download and got a blank page.'): SupportTicket
{
    return SupportTicket::start($user, $subject, $body);
}

beforeEach(fn () => Notification::fake());

describe('Asking the team', function (): void {
    it('opens a ticket with the first message, and tells everyone who handles tickets', function (): void {
        $admin = User::factory()->create();
        $admin->assignRole(Access::ADMIN);
        $support = User::factory()->create();
        $support->assignRole(Access::SUPPORT);
        $bystander = User::factory()->create();
        $user = candidate();

        Livewire::actingAs($user)->test(Tickets::class)
            ->set('subject', '  The PDF export is empty ')
            ->set('body', 'I clicked Download and got a blank page.')
            ->call('send')
            ->assertRedirect(route('support.show', ['id' => SupportTicket::query()->sole()->id]));

        $ticket = SupportTicket::query()->sole();
        expect($ticket->subject)->toBe('The PDF export is empty')
            ->and($ticket->status)->toBe(SupportTicket::OPEN)
            ->and($ticket->user_id)->toBe($user->id)
            ->and($ticket->messages()->sole()->body)->toBe('I clicked Download and got a blank page.');
        Notification::assertSentTo([$admin, $support], TicketWaiting::class);
        Notification::assertNotSentTo([$bystander, $user], TicketWaiting::class);
    });

    it('needs a subject and a message', function (): void {
        Livewire::actingAs(candidate())->test(Tickets::class)
            ->set('subject', ' ')
            ->set('body', str_repeat('a', SupportTicket::BODY_MAX + 1))
            ->call('send')
            ->assertHasErrors(['subject' => 'required', 'body' => 'max']);

        expect(SupportTicket::query()->count())->toBe(0);
    });

    it('lists only the person\'s own tickets, and keeps others\' out of reach', function (): void {
        $user = candidate();
        $mine = ticketFrom($user, 'My question');
        $theirs = ticketFrom(User::factory()->create(), 'Someone else\'s question');

        $this->actingAs($user)->get(route('support'))->assertOk()->assertSee('My question')->assertDontSee('Someone else');
        $this->get(route('support.show', ['id' => $mine->id]))->assertOk()->assertSee('I clicked Download');
        $this->get(route('support.show', ['id' => $theirs->id]))->assertNotFound();
        Livewire::test(Thread::class, ['ticketId' => $theirs->id])->assertNotFound();
    });

    it('sends a reply to whoever has the ticket, or to the whole team while nobody does', function (): void {
        $user = candidate();
        $ticket = ticketFrom($user);
        $support = User::factory()->create();
        $support->assignRole(Access::SUPPORT);
        $ticket->forceFill(['status' => SupportTicket::ANSWERED])->save();

        Livewire::actingAs($user)->test(Thread::class, ['ticketId' => $ticket->id])->set('body', 'Still empty, sorry.')->call('reply')->assertHasNoErrors();
        expect($ticket->fresh()?->status)->toBe(SupportTicket::OPEN);
        Notification::assertSentTo($support, TicketWaiting::class);

        $assignee = User::factory()->create();
        $assignee->assignRole(Access::SUPPORT);
        $ticket->assignee()->associate($assignee)->save();
        Notification::fake();
        Livewire::actingAs($user)->test(Thread::class, ['ticketId' => $ticket->id])->set('body', 'Any news?')->call('reply');
        Notification::assertSentTo($assignee, TicketWaiting::class);
        Notification::assertNotSentTo($support, TicketWaiting::class);
    });

    it('lets the person close their question, and opens it again when they reply', function (): void {
        $user = candidate();
        $ticket = ticketFrom($user);

        Livewire::actingAs($user)->test(Thread::class, ['ticketId' => $ticket->id])->call('close')->assertSee('This question is closed.');
        expect($ticket->fresh()?->status)->toBe(SupportTicket::CLOSED)
            ->and(AuditLog::query()->count())->toBe(0);

        Livewire::actingAs($user)->test(Thread::class, ['ticketId' => $ticket->id])->set('body', 'It happened again.')->call('reply');
        expect($ticket->fresh()?->status)->toBe(SupportTicket::OPEN);
    });

    it('limits how many messages a person sends in an hour, new questions and replies together', function (): void {
        $support = User::factory()->create();
        $support->assignRole(Access::SUPPORT);
        $user = candidate();
        $ticket = ticketFrom($user);
        $form = Livewire::actingAs($user)->test(Tickets::class);
        foreach (range(1, SupportTicket::MESSAGES_PER_HOUR - 1) as $i) {
            $form->set('subject', "Question {$i}")->set('body', 'Hello')->call('send')->assertHasNoErrors();
        }
        Livewire::actingAs($user)->test(Thread::class, ['ticketId' => $ticket->id])->set('body', 'One more thing')->call('reply')->assertHasNoErrors();
        Notification::fake();

        Livewire::actingAs($user)->test(Tickets::class)->set('subject', 'Too many')->set('body', 'Hello')->call('send')
            ->assertHasErrors('body')
            ->assertSee('Try again in 60 minutes.');
        Livewire::actingAs($user)->test(Thread::class, ['ticketId' => $ticket->id])->set('body', 'And another')->call('reply')->assertHasErrors('body');

        expect(SupportTicket::query()->count())->toBe(SupportTicket::MESSAGES_PER_HOUR)
            ->and($ticket->messages()->count())->toBe(2);
        Notification::assertNothingSent();

        $this->travel(61)->minutes();
        Livewire::actingAs($user)->test(Thread::class, ['ticketId' => $ticket->id])->set('body', 'An hour later')->call('reply')->assertHasNoErrors();
    });

    it('shows the Support link in the sidebar', function (): void {
        $this->actingAs(candidate())->get(route('dashboard'))->assertSee(route('support'));
    });
});

describe('Handling a ticket in the admin panel', function (): void {
    it('lists the tickets waiting for the team first, and filters by status and by who has them', function (): void {
        $member = onTicketTeam();
        $waiting = ticketFrom(candidate(), 'Waiting');
        $answered = ticketFrom(candidate(), 'Answered');
        $answered->forceFill(['status' => SupportTicket::ANSWERED])->save();
        $mine = ticketFrom(candidate(), 'Mine');
        $mine->assignee()->associate($member)->save();

        Livewire::test(ListSupportTickets::class)
            ->assertCanSeeTableRecords([$waiting, $mine])
            ->assertCanNotSeeTableRecords([$answered])
            ->filterTable('status', SupportTicket::ANSWERED)
            ->assertCanSeeTableRecords([$answered])
            ->assertCanNotSeeTableRecords([$waiting])
            ->filterTable('status', null)
            ->filterTable('assignee', 'me')
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$waiting, $answered])
            ->filterTable('assignee', 'nobody')
            ->assertCanSeeTableRecords([$waiting, $answered])
            ->assertCanNotSeeTableRecords([$mine]);
    });

    it('takes a ticket from first message to closed: assign, answer by email, reply, close', function (): void {
        $user = candidate();
        $ticket = ticketFrom($user);
        $member = onTicketTeam();

        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->id])
            ->assertSee('I clicked Download and got a blank page.')
            ->callAction('assign', ['assignee_id' => $member->id])
            ->callAction('reply', ['body' => "Thanks! Could you try again?\nWe fixed it."])
            ->assertHasNoActionErrors()
            ->assertSee('Could you try again?');

        $ticket->refresh();
        expect($ticket->assignee_id)->toBe($member->id)
            ->and($ticket->status)->toBe(SupportTicket::ANSWERED)
            ->and($ticket->messages()->get()->last()?->from_team)->toBeTrue();
        Notification::assertSentTo($user, TicketAnswered::class, fn (TicketAnswered $mail): bool => $mail->ticketId === $ticket->id);
        Notification::assertNotSentTo($member, TicketAssigned::class);

        Livewire::actingAs($user)->test(Thread::class, ['ticketId' => $ticket->id])->assertSee('Sven Support from the CareerCraft team')->set('body', 'Works now, thanks.')->call('reply');
        Notification::assertSentTo($member, TicketWaiting::class);

        $this->actingAs($member);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->id])->callAction('close')->assertActionHidden('close')->assertActionVisible('reopen');
        expect($ticket->fresh()?->status)->toBe(SupportTicket::CLOSED)
            ->and(AuditLog::query()->pluck('action')->all())->toBe([AuditLog::TICKET_ASSIGNED, AuditLog::TICKET_STATUS_CHANGED]);

        Livewire::test(ListAuditLogs::class)->assertSee('Sven Support')->assertSee('Waiting for the team → Closed')->assertSee("#{$ticket->id} The PDF export is empty");
    });

    it('tells a colleague when given a ticket, and only gives tickets to people on the team', function (): void {
        $ticket = ticketFrom(candidate());
        $colleague = User::factory()->create(['name' => 'Ida Colleague']);
        $colleague->assignRole(Access::SUPPORT);
        $outsider = User::factory()->create();
        onTicketTeam();

        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->id])->callAction('assign', ['assignee_id' => $colleague->id]);
        expect($ticket->fresh()?->assignee_id)->toBe($colleague->id);
        Notification::assertSentTo($colleague, TicketAssigned::class);

        expect(fn () => $ticket->assignTo($outsider))->toThrow(HttpException::class);
        expect($ticket->fresh()?->assignee_id)->toBe($colleague->id);
    });

    it('counts a custom role with the permission as part of the team', function (): void {
        $role = Role::create(['name' => 'Helpdesk', 'guard_name' => 'web']);
        $role->givePermissionTo(Access::TICKETS);
        $helper = User::factory()->create();
        $helper->assignRole($role);
        $viewer = User::factory()->create();
        $viewer->assignRole(Role::create(['name' => 'Viewer', 'guard_name' => 'web'])->givePermissionTo(Access::VIEW_USERS));

        expect(SupportTicket::team()->pluck('id')->all())->toBe([$helper->id]);
    });

    it('is only for those who handle tickets', function (): void {
        $ticket = ticketFrom(candidate());
        $role = Role::create(['name' => 'Viewer', 'guard_name' => 'web']);
        $role->givePermissionTo(Access::VIEW_USERS);
        onTicketTeam('Viewer');

        $this->get(route('filament.admin.resources.support-tickets.index'))->assertForbidden();
        $this->get(route('filament.admin.resources.support-tickets.view', ['record' => $ticket->id]))->assertForbidden();

        onTicketTeam(Access::SUPPORT, 'Second Support');
        $this->get(route('filament.admin.resources.support-tickets.view', ['record' => $ticket->id]))->assertOk();
    });
});

describe('The emails', function (): void {
    it('shows people\'s words as text, with their line breaks, and links to the ticket', function (): void {
        $user = candidate();
        $mail = (new TicketAnswered(7, 'Export **broken**', "Line one\n[click](https://evil.example)"))->toMail($user)->render();

        expect((string) $mail)->toContain('Line one<br')
            ->toContain('[click](https://evil.example)')
            ->not->toContain('href="https://evil.example"')
            ->toContain(route('support.show', ['id' => 7]));

        $waiting = (string) (new TicketWaiting(7, 'Export', 'Lena Wolf', 'Help'))->toMail($user)->render();
        expect($waiting)->toContain('from Lena Wolf')->toContain(route('filament.admin.resources.support-tickets.view', ['record' => 7]));
    });
});
