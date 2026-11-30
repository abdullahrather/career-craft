<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * What the help center and the updates page share: text the team writes in Markdown, each
 * piece in one language. Visitors read their language, or English while there is nothing in it.
 */
final class Content
{
    /** @return array<string, string> The languages content can be written in, with their names. */
    public static function locales(): array
    {
        /** @var array<string, string> $locales */
        $locales = config('app.locales');

        return $locales;
    }

    /** The team's Markdown as HTML, with any HTML in it shown as text and no script links. */
    public static function html(string $markdown): string
    {
        return Str::markdown($markdown, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }

    /**
     * The language to show from $query: the visitor's if it has anything, else English.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query  Only what may be shown.
     */
    public static function locale(Builder $query): string
    {
        $locale = app()->getLocale();

        return (clone $query)->where('locale', $locale)->exists() ? $locale : 'en';
    }
}
