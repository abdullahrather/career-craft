<?php

declare(strict_types=1);

namespace App\Livewire\Support;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One support ticket as its owner sees it: the messages, a reply, and closing it. */
final class Thread extends Component
{
    #[Locked]
    public int $ticketId;

    public string $body = '';

    public function reply(): void
    {
        $this->body = trim($this->body);
        $this->validate(['body' => ['required', 'string', 'max:'.SupportTicket::BODY_MAX]], attributes: ['body' => __('Message')]);
        $wait = SupportTicket::throttle($this->user());
        if ($wait !== null) {
            $this->addError('body', $wait);

            return;
        }

        $this->ticket()->reply($this->user(), $this->body);
        $this->reset('body');
    }

    public function close(): void
    {
        $this->ticket()->close();
    }

    public function render(): View
    {
        $ticket = $this->ticket();

        return view('livewire.support.thread', ['ticket' => $ticket, 'messages' => $ticket->messages()->with('author')->get()]);
    }

    private function ticket(): SupportTicket
    {
        return $this->user()->supportTickets()->findOrFail($this->ticketId);
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
