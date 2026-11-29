<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A person's public portfolio page at /p/{slug}, made from their career profile. Only a
 * published page can be seen, except by its owner, and only the sections not hidden are on it.
 *
 * @property int $id
 * @property int $user_id
 * @property string $slug
 * @property bool $published
 * @property list<string> $hidden_sections
 * @property int|null $resume_version_id
 * @property string $theme
 * @property-read User $user
 * @property-read ResumeVersion|null $resumeVersion
 */
#[Fillable(['slug', 'published', 'hidden_sections', 'resume_version_id', 'theme'])]
final class Portfolio extends Model
{
    /** The looks a page can have; the first is the default. */
    public const array THEMES = ['clean', 'bold', 'minimal'];

    /** The database default, so a new page has it before it is saved. */
    protected $attributes = ['theme' => 'clean'];

    /** The sections a page can show, in their order on it. */
    public const array SECTIONS = ['photo', 'summary', 'email', 'phone', 'experience', 'projects', 'education', 'skills', 'languages', 'certifications', 'links'];

    /** A new page leaves off the phone number. */
    public const array HIDDEN_AT_FIRST = ['phone'];

    /** Lowercase letters and digits, in words joined by single hyphens. */
    public const string SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<ResumeVersion, $this> */
    public function resumeVersion(): BelongsTo
    {
        return $this->belongsTo(ResumeVersion::class);
    }

    /** @return HasMany<PortfolioVisit, $this> */
    public function visits(): HasMany
    {
        return $this->hasMany(PortfolioVisit::class);
    }

    public function shows(string $section): bool
    {
        return ! in_array($section, $this->hidden_sections, true);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['published' => 'boolean', 'hidden_sections' => 'array'];
    }
}
