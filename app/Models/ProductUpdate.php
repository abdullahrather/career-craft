<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An entry on the updates page: what changed in CareerCraft, in one language. It shows from
 * its publication day on; without one it is a draft.
 *
 * @property int $id
 * @property string $locale
 * @property string $title
 * @property string $body
 * @property Carbon|null $published_on
 */
#[Fillable(['locale', 'title', 'body', 'published_on'])]
final class ProductUpdate extends Model
{
    /** @return Builder<self> */
    public static function visible(): Builder
    {
        return self::query()->whereNotNull('published_on')->whereDate('published_on', '<=', today());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['published_on' => 'date'];
    }
}
