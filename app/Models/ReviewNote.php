<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A coach's note on a candidate's CV or cover letter: a comment, or new wording suggested
 * for one of its texts. The candidate marks a comment done, and accepts or rejects a
 * suggestion; accepting rewrites the text where it lives.
 *
 * @property int $id
 * @property int $user_id The candidate whose CV or letter it is.
 * @property string $reviewable_type
 * @property int $reviewable_id
 * @property int|null $author_id
 * @property string $kind
 * @property string|null $target_type
 * @property int|null $target_id
 * @property string|null $field
 * @property string|null $label
 * @property string|null $original
 * @property string $body
 * @property string $status
 * @property Carbon $created_at
 * @property-read User|null $author
 * @property-read Resume|CoverLetter $reviewable
 */
#[Fillable(['user_id', 'author_id', 'kind', 'target_type', 'target_id', 'field', 'label', 'original', 'body', 'status'])]
final class ReviewNote extends Model
{
    public const string COMMENT = 'comment';

    public const string SUGGESTION = 'suggestion';

    public const string OPEN = 'open';

    public const string ACCEPTED = 'accepted';

    public const string REJECTED = 'rejected';

    public const string DONE = 'done';

    public const int BODY_MAX = 5000;

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return MorphTo<Model, $this> */
    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }
}
