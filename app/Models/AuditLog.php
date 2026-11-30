<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * One thing an admin did. Written with record(), never changed afterwards.
 *
 * @property int $id
 * @property int|null $actor_id
 * @property string $action
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed> $details
 * @property string|null $ip
 * @property Carbon $created_at
 * @property-read User|null $actor
 */
final class AuditLog extends Model
{
    public const string IMPERSONATION_STARTED = 'impersonation.started';

    public const string IMPERSONATION_STOPPED = 'impersonation.stopped';

    public const string PLAN_CHANGED = 'user.plan_changed';

    public const string ROLES_CHANGED = 'user.roles_changed';

    public const string ROLE_SAVED = 'role.saved';

    public const string ROLE_DELETED = 'role.deleted';

    public const string FLAG_CHANGED = 'flag.changed';

    public const string TICKET_ASSIGNED = 'ticket.assigned';

    public const string TICKET_STATUS_CHANGED = 'ticket.status_changed';

    public const string COACHING_STARTED = 'coaching.started';

    public const string COACHING_STOPPED = 'coaching.stopped';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    /**
     * Adds an entry for what the signed-in person (or $actor) did to $subject.
     *
     * @param  array<string, mixed>  $details
     */
    public static function record(string $action, ?Model $subject = null, array $details = [], ?User $actor = null): self
    {
        $actor ??= Auth::user() instanceof User ? Auth::user() : null;

        return self::query()->create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'details' => $details,
            'ip' => request()->ip(),
        ]);
    }

    /** @return array<string, string> Each action, as the audit log shows it. */
    public static function actions(): array
    {
        return [
            self::IMPERSONATION_STARTED => __('Signed in as someone'),
            self::IMPERSONATION_STOPPED => __('Went back to their own account'),
            self::PLAN_CHANGED => __('Changed a plan'),
            self::ROLES_CHANGED => __('Changed someone\'s roles'),
            self::ROLE_SAVED => __('Saved a role'),
            self::ROLE_DELETED => __('Deleted a role'),
            self::FLAG_CHANGED => __('Switched a part of the app'),
            self::TICKET_ASSIGNED => __('Gave a support ticket to someone'),
            self::TICKET_STATUS_CHANGED => __('Changed a support ticket\'s status'),
            self::COACHING_STARTED => __('Opened a candidate\'s account from a workspace'),
            self::COACHING_STOPPED => __('Went back to the workspace'),
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['details' => 'array'];
    }
}
