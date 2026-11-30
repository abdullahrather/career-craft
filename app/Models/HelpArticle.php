<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An article in the help center, in one language. Visitors see it once it is published.
 *
 * @property int $id
 * @property string $locale
 * @property string $title
 * @property string $slug
 * @property string $body
 * @property bool $published
 * @property Carbon $updated_at
 */
#[Fillable(['locale', 'title', 'slug', 'body', 'published'])]
final class HelpArticle extends Model
{
    /** @return Builder<self> */
    public static function visible(): Builder
    {
        return self::query()->where('published', true);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }
}
