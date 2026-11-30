<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Content;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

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

    /** The start of the article as plain text, for its card: the Markdown formatting goes, the words stay. */
    public function excerpt(int $length = 160): string
    {
        return Str::limit(html_entity_decode(strip_tags(Content::html($this->body)), ENT_QUOTES | ENT_HTML5), $length);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }
}
