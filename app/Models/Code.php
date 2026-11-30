<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One redeemable code, stored in upper case without dashes.
 *
 * @property int $id
 * @property int $code_batch_id
 * @property string $code
 * @property int $redemptions How many times it has been redeemed.
 * @property-read CodeBatch $batch
 */
#[Fillable(['code'])]
final class Code extends Model
{
    /** @return BelongsTo<CodeBatch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(CodeBatch::class, 'code_batch_id');
    }

    /** @return HasMany<CodeRedemption, $this> */
    public function redeemed(): HasMany
    {
        return $this->hasMany(CodeRedemption::class);
    }

    /** The code as people see it: ABCD-EFGH-JKLM. */
    public function formatted(): string
    {
        return implode('-', str_split($this->code, 4));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['redemptions' => 'integer'];
    }
}
