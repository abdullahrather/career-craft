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

    public const string ADMIN_GRANTED = 'user.admin_granted';

    public const string ADMIN_REMOVED = 'user.admin_removed';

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
