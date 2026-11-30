<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a team member a colleague gave them a support ticket. */
final class TicketAssigned extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $ticketId, public string $subject) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Support ticket for you: :subject', ['subject' => $this->subject]))
            ->markdown('mail.support-ticket', [
                'heading' => __('A support ticket was given to you'),
                'subject' => $this->subject,
                'from' => null,
                'body' => null,
                'button' => __('Open the ticket'),
                'url' => route('filament.admin.resources.support-tickets.view', ['record' => $this->ticketId]),
            ]);
    }
}
