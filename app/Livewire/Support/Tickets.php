<?php

declare(strict_types=1);

namespace App\Livewire\Support;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/** Someone's support tickets, newest message first, and the form for a new question. */
final class Tickets extends Component
{
    public string $subject = '';

    public string $body = '';

    public function send(): void
    {
        $this->subject = trim($this->subject);
        $this->body = trim($this->body);
        $this->validate([
            'subject' => ['required', 'string', 'max:'.SupportTicket::SUBJECT_MAX],
            'body' => ['required', 'string', 'max:'.SupportTicket::BODY_MAX],
        ], attributes: ['subject' => __('Subject'), 'body' => __('Message')]);
        $wait = SupportTicket::throttle($this->user());
        if ($wait !== null) {
            $this->addError('body', $wait);

            return;
        }

        $ticket = SupportTicket::start($this->user(), $this->subject, $this->body);
        $this->redirectRoute('support.show', ['id' => $ticket->id], navigate: true);
    }

    public function render(): View
    {
        return view('livewire.support.tickets', ['tickets' => $this->user()->supportTickets()->latest('last_message_at')->get()]);
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
