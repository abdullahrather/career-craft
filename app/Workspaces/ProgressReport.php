<?php

declare(strict_types=1);

namespace App\Workspaces;

use App\Models\ReviewNote;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * How far each of a workspace's candidates is: their profile, CVs, applications by stage,
 * coaching notes still to answer, and the last day they used the app themselves (a coach
 * working in their account doesn't count).
 */
final class ProgressReport
{
    /**
     * One row per candidate, by name.
     *
     * @return list<array{user: User, profile: int, resumes: int, applied: int, interviewing: int, offers: int, notes: int, active: Carbon|null}>
     */
    public static function rows(Workspace $workspace): array
    {
        $candidates = $workspace->candidates()
            ->with('profile')
            ->withCount([
                'resumes',
                'applications as applied_count' => fn (Builder $query) => $query->where('status', 'applied'),
                'applications as interviewing_count' => fn (Builder $query) => $query->where('status', 'interviewing'),
                'applications as offers_count' => fn (Builder $query) => $query->where('status', 'offer'),
            ])
            ->orderBy('name')
            ->get();
        $ids = $candidates->modelKeys();
        $notes = ReviewNote::query()->whereIn('user_id', $ids)->where('status', ReviewNote::OPEN)
            ->groupBy('user_id')->selectRaw('user_id, count(*) as open')->pluck('open', 'user_id');
        $active = DB::table('activity_days')->whereIn('user_id', $ids)->groupBy('user_id')->selectRaw('user_id, max(day) as last')->pluck('last', 'user_id');

        return array_values($candidates->map(fn (User $candidate): array => [
            'user' => $candidate,
            'profile' => $candidate->profile?->completeness()['score'] ?? 0,
            'resumes' => self::count($candidate->getAttribute('resumes_count')),
            'applied' => self::count($candidate->getAttribute('applied_count')),
            'interviewing' => self::count($candidate->getAttribute('interviewing_count')),
            'offers' => self::count($candidate->getAttribute('offers_count')),
            'notes' => self::count($notes[$candidate->id] ?? 0),
            'active' => is_string($active[$candidate->id] ?? null) ? Carbon::parse($active[$candidate->id]) : null,
        ])->all());
    }

    private static function count(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
