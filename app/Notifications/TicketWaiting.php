<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the team a support ticket waits for them: a new one, or the person wrote again. */
final class TicketWaiting extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $ticketId, public string $subject, public string $from, public string $body) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Support: :subject', ['subject' => $this->subject]))
            ->markdown('mail.support-ticket', [
                'heading' => __('A support ticket waits for the team'),
                'subject' => $this->subject,
                'from' => $this->from,
                'body' => $this->body,
                'button' => __('Open the ticket'),
                'url' => route('filament.admin.resources.support-tickets.view', ['record' => $this->ticketId]),
            ]);
    }
}
