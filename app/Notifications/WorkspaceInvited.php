<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * An invitation to a workspace, with the link to answer it. For a candidate it says plainly
 * what accepting allows: the coaches can open their account and work in it.
 */
final class WorkspaceInvited extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $workspace, public string $from, public string $role, public string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__(':name invited you to :workspace on CareerCraft', ['name' => $this->from, 'workspace' => $this->workspace]))
            ->markdown('mail.workspace-invited', [
                'workspace' => $this->workspace,
                'from' => $this->from,
                'coach' => $this->role === Workspace::COACH,
                'days' => WorkspaceInvitation::DAYS,
                'url' => route('invitations.show', ['token' => $this->token]),
            ]);
    }
}
