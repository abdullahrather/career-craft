<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Something a person told the team from the app: an idea, a problem or praise. No answer is
 * expected; questions go into a support ticket.
 *
 * @property int $id
 * @property int $user_id
 * @property string $kind
 * @property string $message
 * @property Carbon $created_at
 * @property-read User $user
 */
#[Fillable(['kind', 'message'])]
final class Feedback extends Model
{
    public const UPDATED_AT = null;

    public const int MESSAGE_MAX = 2000;

    /** Feedback a person may send in an hour. */
    public const int PER_HOUR = 5;

    protected $table = 'feedback';

    /** @return array<string, string> Each kind, as people see it. */
    public static function kinds(): array
    {
        return ['idea' => __('An idea'), 'problem' => __('Something isn\'t working'), 'praise' => __('Something I like')];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
