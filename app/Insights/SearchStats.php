<?php

declare(strict_types=1);

namespace App\Insights;

use App\Models\Application;
use App\Models\ApplicationEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * How a person's job search is going, from the applications they sent: how many a week,
 * how many got a reply, an interview or an offer, how long replies took, and which
 * sources, roles, CVs and letter tones did best.
 *
 * @phpstan-type Row array{label: string, applied: int, responses: int, interviews: int, offers: int}
 */
final readonly class SearchStats
{
    /** How many weeks the chart shows, this week included. */
    public const int WEEKS = 12;

    /** @param Collection<int, Application> $applied */
    private function __construct(private Collection $applied) {}

    public static function for(User $user): self
    {
        return new self($user->applications()
            ->whereNotNull('applied_on')
            ->with(['coverLetter', 'events' => fn (HasMany $query) => $query->where('type', 'status')])
            // The first email back from the applied day on; one from before (say, from a recruiter) isn't a reply.
            ->withMin(['receivedEmails as first_reply_at' => fn (Builder $query) => $query->whereColumn('received_emails.received_at', '>=', 'applications.applied_on')], 'received_at')
            ->get());
    }

    public function applied(): int
    {
        return $this->applied->count();
    }

    /** @return array{responses: int, interviews: int, offers: int} */
    public function totals(): array
    {
        return self::row('', $this->applied->all());
    }

    /**
     * The middle number of days from applying to the first email back, with how many
     * applications it's from, or null when no email came back yet.
     *
     * @return array{days: int, from: int}|null
     */
    public function daysToFirstReply(): ?array
    {
        $days = $this->applied
            ->map(fn (Application $application): ?int => self::replyDays($application))
            ->filter(fn (?int $days): bool => $days !== null)
            ->sort()
            ->values();
        if ($days->isEmpty()) {
            return null;
        }

        return ['days' => (int) round((float) $days->median()), 'from' => $days->count()];
    }

    /**
     * Applications sent in each of the last weeks, oldest first, weeks starting on Monday.
     *
     * @return list<array{week: Carbon, applied: int}>
     */
    public function weeks(): array
    {
        $first = today()->startOfWeek()->subWeeks(self::WEEKS - 1);
        $counts = $this->countsByWeek();

        $weeks = [];
        for ($index = 0; $index < self::WEEKS; $index++) {
            $week = $first->copy()->addWeeks($index);
            $weeks[] = ['week' => $week, 'applied' => $counts[$week->toDateString()] ?? 0];
        }

        return $weeks;
    }

    /** Applications sent this week, from Monday. */
    public function thisWeek(): int
    {
        return $this->countsByWeek()[today()->startOfWeek()->toDateString()] ?? 0;
    }

    /**
     * Weeks in a row that reached the goal, up to now, and the most ever. This week joins
     * the streak once it reaches the goal, and doesn't break it before it ends.
     *
     * @return array{current: int, best: int}
     */
    public function streaks(int $goal): array
    {
        $counts = $this->countsByWeek();
        $reached = fn (Carbon $week): bool => ($counts[$week->toDateString()] ?? 0) >= $goal;
        $thisWeek = today()->startOfWeek();

        $current = 0;
        $week = $reached($thisWeek) ? $thisWeek->copy() : $thisWeek->copy()->subWeek();
        while ($reached($week)) {
            $current++;
            $week->subWeek();
        }

        $best = $current;
        $run = 0;
        $week = $counts !== [] ? Carbon::parse((string) min(array_keys($counts))) : $thisWeek->copy();
        for (; $week->lte($thisWeek); $week->addWeek()) {
            $run = $reached($week) ? $run + 1 : 0;
            $best = max($best, $run);
        }

        return ['current' => $current, 'best' => $best];
    }

    /** @return array<array-key, int> Monday's date => applications sent that week. */
    private function countsByWeek(): array
    {
        return $this->applied
            ->countBy(fn (Application $application): string => $application->applied_on?->copy()->startOfWeek()->toDateString() ?? '')
            ->all();
    }

    /**
     * Applications grouped by where the job was found, the job title, the CV and the
     * letter's tone, with the most applications first.
     *
     * @return array<string, list<Row>>
     */
    public function funnels(): array
    {
        $tones = ['formal' => __('Formal'), 'warm' => __('Warm'), 'confident' => __('Confident')];

        return [
            'source' => $this->funnel(fn (Application $application): string => $application->source !== '' ? $application->source : __('Not recorded')),
            'role' => $this->funnel(fn (Application $application): string => $application->title),
            'cv' => $this->funnel(fn (Application $application): string => $application->cv_name ?? __('Not recorded')),
            'tone' => $this->funnel(fn (Application $application): string => $application->coverLetter !== null ? ($tones[$application->coverLetter->tone] ?? $application->coverLetter->tone) : __('No letter recorded')),
        ];
    }

    /**
     * @param  callable(Application): string  $label
     * @return list<Row>
     */
    private function funnel(callable $label): array
    {
        // Grouped regardless of case and spacing, and named as first written.
        $groups = $this->applied->groupBy(fn (Application $application): string => Str::lower(Str::squish($label($application))));
        $rows = $groups->map(fn (Collection $group): array => self::row(Str::squish($label($group->firstOrFail())), $group->all()))->values()->all();
        usort($rows, fn (array $a, array $b): int => [$b['applied'], $a['label']] <=> [$a['applied'], $b['label']]);

        return $rows;
    }

    /**
     * @param  array<int, Application>  $applications
     * @return Row
     */
    private static function row(string $label, array $applications): array
    {
        $count = fn (callable $test): int => count(array_filter($applications, $test));

        return [
            'label' => $label,
            'applied' => count($applications),
            'responses' => $count(fn (Application $application): bool => self::responded($application)),
            'interviews' => $count(fn (Application $application): bool => self::reached($application, ['interviewing', 'offer'])),
            'offers' => $count(fn (Application $application): bool => self::reached($application, ['offer'])),
        ];
    }

    /** An email came back, or the application moved on to an interview, an offer or a rejection. */
    private static function responded(Application $application): bool
    {
        return $application->getAttribute('first_reply_at') !== null
            || self::reached($application, ['interviewing', 'offer', 'rejected']);
    }

    /**
     * Whether the application is in, or was ever moved to, one of the statuses. A rejection
     * after an interview still counts as an interview.
     *
     * @param  list<string>  $statuses
     */
    private static function reached(Application $application, array $statuses): bool
    {
        return in_array($application->status, $statuses, true)
            || $application->events->contains(fn (ApplicationEvent $event): bool => in_array($event->data['to'] ?? null, $statuses, true));
    }

    private static function replyDays(Application $application): ?int
    {
        $first = $application->getAttribute('first_reply_at');
        if (! is_string($first) || $application->applied_on === null) {
            return null;
        }

        return (int) $application->applied_on->diffInDays(Carbon::parse($first)->startOfDay());
    }
}
