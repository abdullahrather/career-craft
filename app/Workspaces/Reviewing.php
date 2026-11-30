<?php

declare(strict_types=1);

namespace App\Workspaces;

use App\Models\CoverLetter;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Resume;
use App\Models\ReviewNote;
use App\Models\User;
use App\Resumes\ResumeDocument;
use Illuminate\Database\Eloquent\Model;

/**
 * What a coach can comment on or reword in a CV or cover letter, and applying a suggestion
 * the candidate accepts. A CV's texts are the profile's, as the CV shows them before any
 * tailoring or translation, so accepting rewrites them in the profile, for every CV.
 */
final class Reviewing
{
    /** Where each kind of text may be: the fields a suggestion may rewrite. */
    private const array FIELDS = [
        Profile::class => ['headline', 'summary'],
        Experience::class => ['title', 'description', 'achievements'],
        Education::class => ['degree', 'field', 'description'],
        Project::class => ['role', 'description', 'achievements'],
        CoverLetter::class => ['subject', 'body'],
    ];

    /**
     * The texts of a CV or letter, in order, each with a key to pick it by and where it lives.
     * A letter's body comes paragraph by paragraph.
     *
     * @return list<array{key: string, label: string, text: string, target: Model, field: string}>
     */
    public static function texts(Resume|CoverLetter $document): array
    {
        $texts = [];
        $add = function (string $label, string $text, Model $target, string $field) use (&$texts): void {
            $text = trim($text);
            $id = $target->getKey();
            if ($text !== '' && is_int($id)) {
                $texts[] = ['key' => sha1($target::class.'|'.$id.'|'.$field.'|'.$text), 'label' => $label, 'text' => $text, 'target' => $target, 'field' => $field];
            }
        };

        if ($document instanceof CoverLetter) {
            $add(__('Subject'), $document->subject, $document, 'subject');
            foreach (preg_split('/\R\s*\R/', (string) $document->body) ?: [] as $paragraph) {
                $add(__('Letter'), $paragraph, $document, 'body');
            }

            return self::unique($texts);
        }

        $doc = ResumeDocument::for($document, tailored: false, translated: false);
        $add(__('Headline'), $doc->profile->headline, $doc->profile, 'headline');
        foreach ($doc->sections() as $section) {
            $content = $section['content'];
            if (is_string($content)) {
                $add(__('Summary'), $content, $doc->profile, 'summary');

                continue;
            }
            foreach ($content as $entry) {
                $label = match (true) {
                    $entry instanceof Experience => __('Work experience').' · '.$entry->title,
                    $entry instanceof Education => __('Education').' · '.$entry->institution,
                    $entry instanceof Project => __('Projects').' · '.$entry->name,
                    default => null,
                };
                if ($label === null) {
                    continue;
                }
                foreach (self::FIELDS[$entry::class] as $field) {
                    $value = $entry->getAttribute($field);
                    foreach (is_array($value) ? $value : [$value] as $line) {
                        $add($label, is_string($line) ? $line : '', $entry, $field);
                    }
                }
            }
        }

        return self::unique($texts);
    }

    /**
     * Rewrites the text a suggestion is about, in its profile entry or letter, if it still
     * reads as it did when the coach suggested the change. Returns whether it could.
     */
    public static function apply(ReviewNote $note): bool
    {
        $target = self::target($note);
        $field = $note->field;
        if ($target === null || $field === null || $note->original === null || ! in_array($field, self::FIELDS[$target::class], true)) {
            return false;
        }

        $value = $target->getAttribute($field);
        if (is_array($value)) {
            $index = array_search($note->original, $value, true);
            if ($index === false) {
                return false;
            }
            $value[$index] = $note->body;
        } elseif (is_string($value) && trim($value) === $note->original) {
            $value = $note->body;
        } elseif ($target instanceof CoverLetter && $field === 'body' && is_string($value) && ($paragraphs = self::replaceParagraph($value, $note->original, $note->body)) !== null) {
            $value = $paragraphs;
        } else {
            return false;
        }

        $target->setAttribute($field, $value);
        $target->save();

        return true;
    }

    /**
     * The letter with the whole paragraph that reads $original replaced, split the way texts()
     * splits it, so the same words inside another paragraph stay. Null if no paragraph reads so.
     */
    private static function replaceParagraph(string $body, string $original, string $replacement): ?string
    {
        // Paragraphs at even positions, the blank lines between them at odd ones.
        $parts = preg_split('/(\R\s*\R)/', $body, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        foreach ($parts as $index => $part) {
            if ($index % 2 === 0 && trim($part) === $original) {
                $parts[$index] = $replacement;

                return implode('', $parts);
            }
        }

        return null;
    }

    /** The profile entry or letter a note is about, only if it belongs to the note's candidate. */
    private static function target(ReviewNote $note): ?Model
    {
        $class = $note->target_type;
        if ($class === null || ! array_key_exists($class, self::FIELDS)) {
            return null;
        }
        $target = $class::query()->find($note->target_id);
        $owner = User::query()->find($note->user_id);
        if (! $target instanceof Model || ! $owner instanceof User) {
            return null;
        }
        $profileId = $owner->profile()->value('id');

        return match (true) {
            $target instanceof CoverLetter => $target->user_id === $owner->id ? $target : null,
            $target instanceof Profile => $target->id === $profileId ? $target : null,
            default => $target->getAttribute('profile_id') === $profileId ? $target : null,
        };
    }

    /**
     * @param  list<array{key: string, label: string, text: string, target: Model, field: string}>  $texts
     * @return list<array{key: string, label: string, text: string, target: Model, field: string}>
     */
    private static function unique(array $texts): array
    {
        $seen = [];

        return array_values(array_filter($texts, function (array $text) use (&$seen): bool {
            if (isset($seen[$text['key']])) {
                return false;
            }

            return $seen[$text['key']] = true;
        }));
    }
}
