<?php

declare(strict_types=1);

namespace App\Notifications;

use Closure;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Something on the platform needs the team (see App\Operations\Alerts). Sent at once, not queued. */
final class OperationsAlert extends Notification
{
    /** @param  Closure(): string  $text  the message, in the language it is called in */
    public function __construct(public Closure $text) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $text = ($this->text)();

        return (new MailMessage)
            ->subject(__('CareerCraft alert: :problem', ['problem' => $text]))
            ->line($text)
            ->action(__('See how the app is running'), route('pulse'));
    }
}
