<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * An interview question a workspace's coaches want its candidates to practise. It shows on
 * every candidate's practice page, next to the questions picked for the job.
 *
 * @property int $id
 * @property int $workspace_id
 * @property string $question
 * @property int|null $created_by
 */
#[Fillable(['question', 'created_by'])]
final class WorkspaceQuestion extends Model
{
    public const UPDATED_AT = null;

    public const int MAX = 500;

    /** Questions one workspace can hold. */
    public const int LIMIT = 100;
}
