<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An invitation to a workspace, sent by email: a colleague as a coach, or a person with an
 * account as a candidate. It is accepted or declined by the account with that address, and
 * runs out after a week.
 *
 * @property int $id
 * @property int $workspace_id
 * @property string $email
 * @property string $role
 * @property string $token_hash
 * @property int|null $invited_by
 * @property Carbon $expires_at
 * @property Carbon $created_at
 * @property-read Workspace $workspace
 */
#[Fillable(['email', 'role', 'token_hash', 'invited_by', 'expires_at'])]
final class WorkspaceInvitation extends Model
{
    public const UPDATED_AT = null;

    public const int DAYS = 7;

    /** The pending invitation behind a link, if it hasn't run out. */
    public static function findByToken(string $token): ?self
    {
        return self::query()->where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->with('workspace')->first();
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
