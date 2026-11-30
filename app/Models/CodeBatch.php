<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A batch of redeemable codes, all for the same thing: the Lifetime plan, or a percentage
 * off the next payment.
 *
 * @property int $id
 * @property string $name
 * @property string $kind lifetime or discount
 * @property int|null $percent_off
 * @property int $uses_per_code
 * @property Carbon|null $expires_at
 * @property string|null $stripe_coupon
 */
#[Fillable(['name', 'kind', 'percent_off', 'uses_per_code', 'expires_at'])]
final class CodeBatch extends Model
{
    public const string LIFETIME = 'lifetime';

    public const string DISCOUNT = 'discount';

    /** @return HasMany<Code, $this> */
    public function codes(): HasMany
    {
        return $this->hasMany(Code::class);
    }

    public function expired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'percent_off' => 'integer', 'uses_per_code' => 'integer'];
    }
}
