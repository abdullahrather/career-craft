<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A private link to a saved CV version at /cv/{token}, made for one person, so the owner
 * can see whether and how often it was opened.
 *
 * @property int $id
 * @property int $resume_version_id
 * @property string $token
 * @property string $label
 * @property int $views
 * @property Carbon|null $last_viewed_at
 * @property Carbon $created_at
 * @property-read ResumeVersion $resumeVersion
 */
#[Fillable(['label'])]
final class ShareLink extends Model
{
    /** The database default, so a new link counts from zero before it is reloaded. */
    protected $attributes = ['views' => 0];

    /** Makes a link with a token no one can guess. */
    public static function makeFor(ResumeVersion $version, string $label): self
    {
        $link = new self(['label' => $label]);
        $link->resume_version_id = $version->id;
        $link->token = Str::random(32);
        $link->save();

        return $link;
    }

    /** @return BelongsTo<ResumeVersion, $this> */
    public function resumeVersion(): BelongsTo
    {
        return $this->belongsTo(ResumeVersion::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['views' => 'integer', 'last_viewed_at' => 'datetime'];
    }
}
