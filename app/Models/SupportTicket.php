<?php

declare(strict_types=1);

namespace App\Models;

use App\Admin\Access;
use App\Notifications\TicketAnswered;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketWaiting;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

/**
 * A question someone sent the team, with the messages back and forth. It waits for the team
 * (open) until the team answers, then for the person (answered); either side's message moves
 * it back and forth, and the person or the team can close it. A new message opens it again.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $assignee_id
 * @property string $subject
 * @property string $status
 * @property Carbon $last_message_at
 * @property Carbon $created_at
 * @property-read User $user
 * @property-read User|null $assignee
 */
#[Fillable(['subject', 'status', 'last_message_at'])]
final class SupportTicket extends Model
{
    public const string OPEN = 'open';

    public const string ANSWERED = 'answered';

    public const string CLOSED = 'closed';

    public const int SUBJECT_MAX = 150;

    public const int BODY_MAX = 5000;

    /** Messages a person may send in an hour, new questions and replies together: each can email the whole team. */
    public const int MESSAGES_PER_HOUR = 10;

    /**
     * Counts one message from the person, or says when they may send again (null when they may now).
     * Used before their message is saved, so a script can't flood the team's inboxes.
     */
    public static function throttle(User $user): ?string
    {
        $key = "support-messages:{$user->id}";
        if (RateLimiter::tooManyAttempts($key, self::MESSAGES_PER_HOUR)) {
            return __('You sent many messages in a short time. Try again in :minutes minutes.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]);
        }
        RateLimiter::hit($key, 3600);

        return null;
    }

    /** @return array<string, string> Each status, as people see it. */
    public static function statuses(): array
    {
        return [self::OPEN => __('Waiting for the team'), self::ANSWERED => __('Answered'), self::CLOSED => __('Closed')];
    }

    /**
     * Those who handle tickets: admins, and everyone whose roles give the permission.
     *
     * @return Builder<User>
     */
    public static function team(): Builder
    {
        return User::query()->where(fn (Builder $query) => $query
            ->whereHas('roles', fn (Builder $roles) => $roles->where('name', Access::ADMIN))
            ->orWhereHas('roles.permissions', fn (Builder $permissions) => $permissions->where('name', Access::TICKETS)));
    }

    /** Opens a ticket with its first message, and tells the team. */
    public static function start(User $user, string $subject, string $body): self
    {
        $ticket = DB::transaction(function () use ($user, $subject, $body): self {
            $ticket = new self(['subject' => $subject, 'status' => self::OPEN, 'last_message_at' => now()]);
            $ticket->user()->associate($user)->save();
            $ticket->messages()->create(['author_id' => $user->id, 'from_team' => false, 'body' => $body]);

            return $ticket;
        });
        $ticket->tellTeam($body);

        return $ticket;
    }

    /**
     * A message on the ticket. From the person, it waits for the team, who are told; from
     * anyone else (the team), it waits for the person, who gets the answer by email.
     */
    public function reply(User $author, string $body): SupportMessage
    {
        $fromTeam = $author->id !== $this->user_id;
        $message = DB::transaction(function () use ($author, $body, $fromTeam): SupportMessage {
            $message = $this->messages()->create(['author_id' => $author->id, 'from_team' => $fromTeam, 'body' => $body]);
            $this->forceFill(['status' => $fromTeam ? self::ANSWERED : self::OPEN, 'last_message_at' => now()])->save();

            return $message;
        });

        if ($fromTeam) {
            $this->user->notify(new TicketAnswered($this->id, $this->subject, $body));
        } else {
            $this->tellTeam($body);
        }

        return $message;
    }

    /** Closed by the person it belongs to. */
    public function close(): void
    {
        $this->forceFill(['status' => self::CLOSED])->save();
    }

    /** The team sets the status, which goes into the audit log. */
    public function changeStatus(string $status): void
    {
        abort_unless(array_key_exists($status, self::statuses()), 422);
        if ($status === $this->status) {
            return;
        }
        AuditLog::record(AuditLog::TICKET_STATUS_CHANGED, $this, ['from' => $this->status, 'to' => $status]);
        $this->forceFill(['status' => $status])->save();
    }

    /** Gives the ticket to someone on the team, or to nobody, logged; they are told unless they took it themselves. */
    public function assignTo(?User $member): void
    {
        abort_if($member !== null && ! self::team()->whereKey($member->id)->exists(), 422);
        if ($member?->id === $this->assignee_id) {
            return;
        }
        AuditLog::record(AuditLog::TICKET_ASSIGNED, $this, ['to' => $member?->name]);
        $this->assignee()->associate($member)->save();
        if ($member !== null && $member->id !== auth()->id()) {
            $member->notify(new TicketAssigned($this->id, $this->subject));
        }
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** @return HasMany<SupportMessage, $this> Oldest first. */
    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class)->oldest('id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    /** A message from the person reaches whoever has the ticket, or the whole team while nobody has it. */
    private function tellTeam(string $body): void
    {
        $recipients = $this->assignee ?? self::team()->get();
        Notification::send($recipients, new TicketWaiting($this->id, $this->subject, $this->user->name, $body));
    }
}
