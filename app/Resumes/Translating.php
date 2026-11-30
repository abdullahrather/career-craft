<?php

declare(strict_types=1);

namespace App\Resumes;

use App\Ai\Agents\Writer;
use App\Jobs\TranslateText;
use App\Models\Education;
use App\Models\Experience;
use App\Models\ProfileLanguage;
use App\Models\Project;
use App\Models\Resume;
use App\Models\ResumeTranslation;
use App\Models\TailoredChange;
use Illuminate\Support\Facades\DB;

/**
 * Translates what a CV shows into the CV's language: the AI suggests a translation for each
 * text that isn't in that language yet, and the candidate accepts, edits or rejects it.
 * The translations belong to the CV; the profile keeps its own wording.
 */
final class Translating
{
    /** The texts per CV that are translated at most, so one click can't use a whole AI allowance. */
    public const int MAX_TEXTS = 60;

    /**
     * The texts the CV shows that are not in its language and have no translation yet, in
     * the order they appear, each with where it is on the CV.
     *
     * @return list<array{label: string, text: string}>
     */
    public static function pending(Resume $resume): array
    {
        $done = $resume->translations()
            ->where('language', $resume->language)
            ->where('status', '!=', TailoredChange::FAILED)
            ->pluck('original')
            ->all();

        return array_values(array_filter(
            self::texts($resume),
            fn (array $text): bool => ! in_array($text['text'], $done, true) && Writer::isGerman($text['text']) !== ($resume->language === 'de'),
        ));
    }

    /** Asks the AI for a translation of each pending text, after clearing failed and outdated ones. */
    public static function start(Resume $resume): void
    {
        $shown = array_column(self::texts($resume), 'text');
        $pending = array_slice(self::pending($resume), 0, self::MAX_TEXTS);

        $created = DB::transaction(function () use ($resume, $shown, $pending): array {
            // A failed one is asked again; one whose text the CV no longer shows is gone for good.
            $resume->translations()->where('language', $resume->language)
                ->where(fn ($query) => $query->where('status', TailoredChange::FAILED)->orWhereNotIn('original', $shown === [] ? [''] : $shown))
                ->delete();
            $last = $resume->translations()->max('position');
            $position = is_numeric($last) ? (int) $last : 0;

            return array_map(fn (array $text): ResumeTranslation => $resume->translations()->create([
                'language' => $resume->language,
                'label' => mb_substr($text['label'], 0, 300),
                'position' => ++$position,
                'original' => $text['text'],
                'status' => TailoredChange::WAITING,
            ]), $pending);
        });

        foreach ($created as $translation) {
            TranslateText::dispatch($translation);
        }
    }

    /**
     * Every text the CV shows that can be translated, once each: the headline, the summary,
     * and job titles, descriptions, bullet points, degrees, project roles and language names.
     * Accepted rewordings of a tailored CV are what get translated.
     *
     * @return list<array{label: string, text: string}>
     */
    private static function texts(Resume $resume): array
    {
        $doc = ResumeDocument::for($resume, translated: false);
        $texts = [['label' => __('Headline'), 'text' => $doc->headline()]];
        foreach ($doc->sections() as $section) {
            $content = $section['content'];
            if (is_string($content)) {
                $texts[] = ['label' => __('Summary'), 'text' => $content];

                continue;
            }
            foreach ($content as $entry) {
                $label = match (true) {
                    $entry instanceof Experience => __('Work experience').' · '.$entry->title,
                    $entry instanceof Education => __('Education').' · '.$entry->institution,
                    $entry instanceof Project => __('Projects').' · '.$entry->name,
                    $entry instanceof ProfileLanguage => __('Languages'),
                    default => null,
                };
                if ($label === null) {
                    continue;
                }
                foreach (ResumeDocument::TRANSLATED[$entry::class] as $field) {
                    $value = $entry->getAttribute($field);
                    foreach (is_array($value) ? $value : [$value] as $line) {
                        $texts[] = ['label' => $label, 'text' => is_string($line) ? trim($line) : ''];
                    }
                }
            }
        }

        $seen = [];

        return array_values(array_filter($texts, function (array $text) use (&$seen): bool {
            if ($text['text'] === '' || isset($seen[$text['text']])) {
                return false;
            }
            $seen[$text['text']] = true;

            return true;
        }));
    }
}
