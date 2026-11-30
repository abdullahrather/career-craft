<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A CV look a workspace's coaches share: the template and its settings (font, colour,
 * length, section order and the rest), saved from one candidate's CV to use on others.
 *
 * @property int $id
 * @property int $workspace_id
 * @property string $name
 * @property string $template
 * @property array<string, mixed> $settings
 * @property int|null $created_by
 */
#[Fillable(['name', 'template', 'settings', 'created_by'])]
final class WorkspaceTemplate extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['settings' => 'array'];
    }
}
