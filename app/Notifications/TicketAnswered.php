<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The team's answer to someone's support ticket, in their language, with a link to reply. */
final class TicketAnswered extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $ticketId, public string $subject, public string $body) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Re: :subject', ['subject' => $this->subject]))
            ->markdown('mail.support-ticket', [
                'heading' => __('The team answered your question'),
                'subject' => $this->subject,
                'from' => null,
                'body' => $this->body,
                'button' => __('Reply'),
                'url' => route('support.show', ['id' => $this->ticketId]),
            ]);
    }
}
