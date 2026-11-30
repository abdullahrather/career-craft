<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A person's use of a code. A discount stays open until a payment uses it.
 *
 * @property int $id
 * @property int $code_id
 * @property int $user_id
 * @property Carbon|null $used_at
 * @property-read Code $code
 * @property-read User $user
 */
#[Fillable(['user_id', 'used_at'])]
final class CodeRedemption extends Model
{
    /** @return BelongsTo<Code, $this> */
    public function code(): BelongsTo
    {
        return $this->belongsTo(Code::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['used_at' => 'datetime'];
    }
}
