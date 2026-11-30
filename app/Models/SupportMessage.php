<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One message on a support ticket, from the person or from the team.
 *
 * @property int $id
 * @property int $support_ticket_id
 * @property int|null $author_id
 * @property bool $from_team
 * @property string $body
 * @property Carbon $created_at
 * @property-read User|null $author
 */
#[Fillable(['author_id', 'from_team', 'body'])]
final class SupportMessage extends Model
{
    public const UPDATED_AT = null;

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['from_team' => 'boolean'];
    }
}
