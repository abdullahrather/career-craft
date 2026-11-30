<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One text of a CV translated into the CV's language. It replaces the text wherever the CV
 * shows exactly the original, once accepted. The statuses are the tailoring ones.
 *
 * @property int $id
 * @property int $resume_id
 * @property string $language
 * @property string $label
 * @property int $position
 * @property string $original
 * @property string|null $suggestion
 * @property list<array{quote: string, kind: string}> $flags
 * @property bool $checked
 * @property bool $confirmed
 * @property string $status
 * @property string|null $error
 * @property-read Resume $resume
 */
#[Fillable(['language', 'label', 'position', 'original', 'suggestion', 'flags', 'checked', 'confirmed', 'status', 'error'])]
final class ResumeTranslation extends Model
{
    protected $attributes = ['flags' => '[]'];

    /** @return BelongsTo<Resume, $this> */
    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    /** Whether something must be confirmed before it can be accepted: a flag, or a check that couldn't run. */
    public function blocked(): bool
    {
        return ($this->flags !== [] || ! $this->checked) && ! $this->confirmed;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['flags' => 'array', 'checked' => 'boolean', 'confirmed' => 'boolean'];
    }
}
