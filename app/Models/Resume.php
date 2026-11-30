<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * A CV: a template and its settings, filled from the career profile.
 *
 * @phpstan-type Settings array{font: string, accent: string, pages: int, size: int, spacing: string, sections: list<string>, hidden: list<string>, photo: bool, signature: bool}
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $job_post_id The job post a tailored CV was made for.
 * @property string $name
 * @property string $language
 * @property string $template
 * @property array<string, mixed> $settings
 * @property Carbon $updated_at
 * @property-read User $user
 * @property-read JobPost|null $jobPost
 */
#[Fillable(['name', 'language', 'template', 'settings'])]
final class Resume extends Model
{
    /** Template => its default font and accent colour, and the section order that suits it where that isn't the usual one. */
    public const array TEMPLATES = [
        'classic' => ['font' => 'source-serif-4', 'accent' => '#1f2937'],
        'modern' => ['font' => 'instrument-sans', 'accent' => '#0f766e'],
        'compact' => ['font' => 'ibm-plex-sans', 'accent' => '#1e3a8a'],
        'timeline' => ['font' => 'ibm-plex-sans', 'accent' => '#1e3a8a'],
        'developer' => ['font' => 'ibm-plex-sans', 'accent' => '#166534', 'sections' => ['summary', 'skills', 'projects', 'experiences', 'educations', 'certifications', 'languages']],
        'analyst' => ['font' => 'instrument-sans', 'accent' => '#1e3a8a', 'sections' => ['summary', 'skills', 'experiences', 'projects', 'educations', 'certifications', 'languages']],
        'academic' => ['font' => 'lora', 'accent' => '#1f2937', 'sections' => ['summary', 'educations', 'experiences', 'projects', 'certifications', 'languages', 'skills']],
        'designer' => ['font' => 'instrument-sans', 'accent' => '#6b21a8', 'sections' => ['summary', 'projects', 'experiences', 'skills', 'educations', 'certifications', 'languages']],
        'creative' => ['font' => 'instrument-sans', 'accent' => '#0f766e'],
        'entry' => ['font' => 'instrument-sans', 'accent' => '#9a3412', 'sections' => ['summary', 'educations', 'projects', 'skills', 'experiences', 'certifications', 'languages']],
        'executive' => ['font' => 'source-serif-4', 'accent' => '#1f2937', 'sections' => ['summary', 'experiences', 'educations', 'skills', 'certifications', 'languages', 'projects']],
        'lebenslauf' => ['font' => 'ibm-plex-sans', 'accent' => '#881337'],
    ];

    /** Font alias (from vite.config.js) => the CSS font stack. */
    public const array FONTS = [
        'instrument-sans' => "'Instrument Sans', Arial, sans-serif",
        'ibm-plex-sans' => "'IBM Plex Sans', Arial, sans-serif",
        'source-serif-4' => "'Source Serif 4', Georgia, serif",
        'lora' => "'Lora', Georgia, serif",
    ];

    /** Font alias => family name, as in the font files and Word documents. */
    public const array FONT_NAMES = [
        'instrument-sans' => 'Instrument Sans',
        'ibm-plex-sans' => 'IBM Plex Sans',
        'source-serif-4' => 'Source Serif 4',
        'lora' => 'Lora',
    ];

    /** Accent colours dark enough to read as text on white. */
    public const array ACCENTS = ['#1f2937', '#0f766e', '#1e3a8a', '#881337', '#166534', '#6b21a8', '#9a3412'];

    /** The profile sections a CV can show, in their usual order. */
    public const array SECTIONS = ['summary', 'experiences', 'educations', 'skills', 'languages', 'projects', 'certifications'];

    /** What a CV can hide: its sections, and the links shown at the top next to the email. */
    public const array HIDEABLE = [...self::SECTIONS, 'links'];

    public const array LANGUAGES = ['en', 'de'];

    /** The length aimed for: one page, two pages, or 0 for no limit. */
    public const array LENGTHS = [1, 2, 0];

    /** Text sizes, in tenths of a point: 9 pt to 12 pt. */
    public const array SIZES = [90, 95, 100, 105, 110, 115, 120];

    /** Spacing => the gap between sections, in millimetres; entries get 60% of it. */
    public const array SPACINGS = ['compact' => 3.4, 'normal' => 5.0, 'roomy' => 6.5];

    /** The text size that suits a length, until the person picks another. */
    public static function sizeFor(int $pages): int
    {
        return $pages === 1 ? 95 : 105;
    }

    /** The spacing that suits a length, until the person picks another. */
    public static function spacingFor(int $pages): string
    {
        return $pages === 1 ? 'compact' : 'normal';
    }

    /** Two-column templates: applicant tracking systems can mix up their columns, so they suit CVs sent straight to a person. */
    public const array TWO_COLUMN = ['creative'];

    /** @return array<string, array{name: string, description: string, group: string}> */
    public static function templateOptions(): array
    {
        $any = __('For any role');
        $field = __('For your field');
        $stage = __('For your career stage');

        return [
            'classic' => ['name' => __('Classic'), 'description' => __('Centred and traditional, for any role.'), 'group' => $any],
            'modern' => ['name' => __('Modern'), 'description' => __('Your name and headings in colour, with a clean layout.'), 'group' => $any],
            'compact' => ['name' => __('Compact'), 'description' => __('Tight spacing, to fit a long career on fewer pages.'), 'group' => $any],
            'timeline' => ['name' => __('Timeline'), 'description' => __('For a clear career path. Dates down the left, with each job as a step on a line.'), 'group' => $any],
            'developer' => ['name' => __('Developer'), 'description' => __('For software, DevOps and data engineers. Your tech stack first, then projects with their links.'), 'group' => $field],
            'analyst' => ['name' => __('Analyst'), 'description' => __('For data, business and finance analysts. Skills grouped by level, and the figures in your results in bold.'), 'group' => $field],
            'academic' => ['name' => __('Academic'), 'description' => __('For research, teaching and PhD applications. Education first, plain and formal.'), 'group' => $field],
            'designer' => ['name' => __('Designer'), 'description' => __('For graphic, UX and product designers. A bold colour header, projects first and skills as tags.'), 'group' => $field],
            'creative' => ['name' => __('Creative'), 'description' => __('For marketing, media and content roles. Two columns, with skills and languages in a coloured sidebar.'), 'group' => $field],
            'entry' => ['name' => __('Entry level'), 'description' => __('For students, graduates and career changers. Education and projects before work experience.'), 'group' => $stage],
            'executive' => ['name' => __('Executive'), 'description' => __('For managers, leads and directors. A large name, your profile in a box, and plenty of room.'), 'group' => $stage],
            'lebenslauf' => ['name' => __('German Lebenslauf'), 'description' => __('The German tabular CV, with photo, personal details and a signature line.'), 'group' => __('For a country')],
        ];
    }

    /**
     * The template options under their group headings, in the order above.
     *
     * @return array<string, array<string, array{name: string, description: string, group: string}>>
     */
    public static function templateGroups(): array
    {
        $groups = [];
        foreach (self::templateOptions() as $key => $option) {
            $groups[$option['group']][$key] = $option;
        }

        return $groups;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<JobPost, $this> */
    public function jobPost(): BelongsTo
    {
        return $this->belongsTo(JobPost::class);
    }

    /** @return HasMany<TailoredChange, $this> In the order they appear on the CV. */
    public function changes(): HasMany
    {
        return $this->hasMany(TailoredChange::class)->orderBy('position');
    }

    /** @return HasMany<ResumeTranslation, $this> In the order they appear on the CV. */
    public function translations(): HasMany
    {
        return $this->hasMany(ResumeTranslation::class)->orderBy('position');
    }

    /** @return HasMany<ResumeVersion, $this> Newest first. */
    public function versions(): HasMany
    {
        return $this->hasMany(ResumeVersion::class)->orderByDesc('number');
    }

    /**
     * The settings for a new CV with this template.
     *
     * @return Settings
     */
    public static function defaults(string $template): array
    {
        $look = self::TEMPLATES[$template] ?? self::TEMPLATES['classic'];

        return [
            'font' => $look['font'],
            'accent' => $look['accent'],
            'pages' => 2,
            'size' => self::sizeFor(2),
            'spacing' => self::spacingFor(2),
            'sections' => $look['sections'] ?? self::SECTIONS,
            'hidden' => [],
            // German CVs usually have a photo and are signed; elsewhere they usually aren't.
            'photo' => $template === 'lebenslauf',
            'signature' => $template === 'lebenslauf',
        ];
    }

    /**
     * The saved settings, with anything missing or unknown replaced by the default.
     *
     * @return Settings
     */
    public function look(): array
    {
        $defaults = self::defaults($this->template);
        $saved = $this->settings;
        $sections = self::known($saved['sections'] ?? null);
        $font = $saved['font'] ?? null;
        $accent = $saved['accent'] ?? null;
        $pages = in_array($saved['pages'] ?? null, self::LENGTHS, true) ? (int) $saved['pages'] : 2;

        return [
            'font' => is_string($font) && array_key_exists($font, self::FONTS) ? $font : $defaults['font'],
            'accent' => is_string($accent) && in_array($accent, self::ACCENTS, true) ? $accent : $defaults['accent'],
            'pages' => $pages,
            // CVs saved before these settings existed keep the size and spacing they had.
            'size' => in_array($saved['size'] ?? null, self::SIZES, true) ? (int) $saved['size'] : self::sizeFor($pages),
            'spacing' => is_string($saved['spacing'] ?? null) && array_key_exists($saved['spacing'], self::SPACINGS) ? $saved['spacing'] : self::spacingFor($pages),
            // Sections added to the app later go at the end, in the template's order.
            'sections' => [...$sections, ...array_values(array_diff($defaults['sections'], $sections))],
            'hidden' => self::known($saved['hidden'] ?? null, self::HIDEABLE),
            'photo' => is_bool($saved['photo'] ?? null) ? $saved['photo'] : $defaults['photo'],
            'signature' => is_bool($saved['signature'] ?? null) ? $saved['signature'] : $defaults['signature'],
        ];
    }

    /**
     * @param  list<string>  $names
     * @return list<string> The names in a saved list that are among $names (the sections by default), each once.
     */
    private static function known(mixed $list, array $names = self::SECTIONS): array
    {
        return is_array($list) ? array_values(array_unique(array_filter($list, fn (mixed $name): bool => is_string($name) && in_array($name, $names, true)))) : [];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    /** A coach's notes go with it: they point at it without a foreign key. */
    protected static function booted(): void
    {
        self::deleting(fn (self $document) => $document->reviewNotes()->delete());
    }

    /** @return MorphMany<ReviewNote, $this> A coach's notes on it. */
    public function reviewNotes(): MorphMany
    {
        return $this->morphMany(ReviewNote::class, 'reviewable');
    }
}
