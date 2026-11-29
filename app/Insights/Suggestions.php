<?php

declare(strict_types=1);

namespace App\Insights;

use App\Models\Application;
use Illuminate\Database\Eloquent\Collection;

/**
 * Plain suggestions from the person's own applications, such as "Letters under 250 words
 * got twice the replies of longer letters". Each compares the reply rates of two groups,
 * and is only made when both groups are big enough and one does clearly better, so a
 * lucky reply or two doesn't turn into advice.
 */
final readonly class Suggestions
{
    /** Letters shorter than this many words count as short. */
    public const int SHORT_LETTER = 250;

    /** The better group needs at least this many times the other's rate… */
    private const float FACTOR = 1.5;

    /** …and this many percentage points more. */
    private const int POINTS = 15;

    /**
     * @param  Collection<int, Application>  $applied
     * @param  list<array{label: string, applied: int, responses: int, interviews: int, offers: int, version: int|null, ranked: bool, best: bool}>  $cvVersions
     */
    public function __construct(private Collection $applied, private array $cvVersions) {}

    /** @return list<array{text: string, detail: string}> The clearest difference first. */
    public function all(): array
    {
        $found = array_values(array_filter([$this->cvVersion(), $this->source(), $this->letterLength(), $this->tailoring(), $this->tone()], fn (?array $suggestion): bool => $suggestion !== null));
        usort($found, fn (array $a, array $b): int => $b['gap'] <=> $a['gap']);

        return array_map(fn (array $suggestion): array => ['text' => $suggestion['text'], 'detail' => $suggestion['detail']], $found);
    }

    /** @return array{text: string, detail: string, gap: float}|null */
    private function cvVersion(): ?array
    {
        if ($this->cvVersions === [] || ! $this->cvVersions[0]['best']) {
            return null;
        }
        [$best, $next] = [$this->cvVersions[0], $this->cvVersions[1]];

        return self::compare(
            [$best['responses'], $best['applied'], __('Your CV “:cv”', ['cv' => $best['label']]), ''],
            [$next['responses'], $next['applied'], '', ''],
            onlyIfFirstWins: true,
            others: __('the next best, “:cv”', ['cv' => $next['label']]),
        );
    }

    /**
     * The source whose jobs did best against all the other recorded sources.
     *
     * @return array{text: string, detail: string, gap: float}|null
     */
    private function source(): ?array
    {
        return $this->bestGroup(
            $this->applied->filter(fn (Application $application): bool => $application->source !== ''),
            fn (Application $application): string => mb_strtolower(trim($application->source)),
            fn (Application $application): string => __('Jobs found on :source', ['source' => trim($application->source)]),
            __('jobs from other sources'),
        );
    }

    /**
     * The letter tone that did best against the other tones.
     *
     * @return array{text: string, detail: string, gap: float}|null
     */
    private function tone(): ?array
    {
        $tones = ['formal' => __('Formal letters'), 'warm' => __('Warm letters'), 'confident' => __('Confident letters')];

        return $this->bestGroup(
            $this->applied->filter(fn (Application $application): bool => $application->coverLetter !== null),
            fn (Application $application): string => (string) $application->coverLetter?->tone,
            fn (Application $application): string => $tones[(string) $application->coverLetter?->tone] ?? (string) $application->coverLetter?->tone,
            __('letters in other tones'),
        );
    }

    /** @return array{text: string, detail: string, gap: float}|null */
    private function letterLength(): ?array
    {
        $withLetter = $this->applied->filter(fn (Application $application): bool => trim((string) $application->coverLetter?->body) !== '');
        $short = $withLetter->filter(fn (Application $application): bool => self::words((string) $application->coverLetter?->body) < self::SHORT_LETTER);

        return self::compare(
            [...self::counts($short), __('Letters under :count words', ['count' => self::SHORT_LETTER]), __('longer letters')],
            [...self::counts($withLetter->diffKeys($short)), __('Letters of :count words or more', ['count' => self::SHORT_LETTER]), __('shorter letters')],
        );
    }

    /** @return array{text: string, detail: string, gap: float}|null */
    private function tailoring(): ?array
    {
        $withCv = $this->applied->filter(fn (Application $application): bool => $application->resumeVersion !== null);
        // Tailored for a job post, or holding tailored changes, which stay when the post is deleted.
        $tailored = $withCv->filter(fn (Application $application): bool => $application->resumeVersion !== null
            && ($application->resumeVersion->resume->job_post_id !== null || (bool) $application->resumeVersion->resume->getAttribute('changes_exists')));

        return self::compare(
            [...self::counts($tailored), __('CVs tailored to the job'), __('general CVs')],
            [...self::counts($withCv->diffKeys($tailored)), __('General CVs'), __('tailored CVs')],
        );
    }

    /**
     * Compares each group, big enough, with the rest, and keeps the one furthest ahead.
     *
     * @param  Collection<int, Application>  $applications
     * @param  callable(Application): string  $key
     * @param  callable(Application): string  $name
     * @return array{text: string, detail: string, gap: float}|null
     */
    private function bestGroup(Collection $applications, callable $key, callable $name, string $others): ?array
    {
        $best = null;
        // Keys kept, so the rest is everything not in the group.
        /** @var Collection<int, Application> $group */
        foreach ($applications->groupBy($key, preserveKeys: true) as $group) {
            $rest = $applications->diffKeys($group);
            $found = self::compare([...self::counts($group), $name($group->firstOrFail()), ''], [...self::counts($rest), '', ''], onlyIfFirstWins: true, others: $others);
            if ($found !== null && ($best === null || $found['gap'] > $best['gap'])) {
                $best = $found;
            }
        }

        return $best;
    }

    /**
     * A suggestion when both groups have enough applications and one has a clearly better
     * reply rate. Each group is [replies, sent, its name, its name for the other group].
     *
     * @param  array{0: int, 1: int, 2: string, 3: string}  $a
     * @param  array{0: int, 1: int, 2: string, 3: string}  $b
     * @return array{text: string, detail: string, gap: float}|null
     */
    private static function compare(array $a, array $b, bool $onlyIfFirstWins = false, ?string $others = null): ?array
    {
        if ($a[1] < SearchStats::ENOUGH || $b[1] < SearchStats::ENOUGH) {
            return null;
        }
        $rateA = $a[0] * 100 / $a[1];
        $rateB = $b[0] * 100 / $b[1];
        if ($rateA < $rateB) {
            if ($onlyIfFirstWins) {
                return null;
            }
            [$a, $b, $rateA, $rateB] = [$b, $a, $rateB, $rateA];
        }
        if ($rateA - $rateB < self::POINTS || $rateA < $rateB * self::FACTOR) {
            return null;
        }

        $group = $a[2];
        $others ??= $a[3];
        // The whole number of times the rate, rounded down and worked out from the counts, so
        // "3 times" is never said of 2.5 times, and 6 times isn't lost to 5.999… in floats.
        $times = $b[0] > 0 ? intdiv($a[0] * $b[1], $a[1] * $b[0]) : 0;
        $text = match (true) {
            $b[0] === 0 => __(':group got replies, and :others none.', ['group' => $group, 'others' => $others]),
            $times >= 2 => trans_choice('{2} :group got twice the replies of :others.|[3,*] :group got :count times the replies of :others.', $times, ['group' => $group, 'others' => $others]),
            default => __(':group got more replies than :others.', ['group' => $group, 'others' => $others]),
        };

        return [
            'text' => $text,
            'detail' => __(':rate% of :count got a reply, against :other% of :otherCount.', ['rate' => (int) round($rateA), 'count' => $a[1], 'other' => (int) round($rateB), 'otherCount' => $b[1]]),
            'gap' => $rateA - $rateB,
        ];
    }

    /**
     * @param  Collection<int, Application>  $applications
     * @return array{0: int, 1: int} Replies and applications.
     */
    private static function counts(Collection $applications): array
    {
        return [$applications->filter(fn (Application $application): bool => SearchStats::responded($application))->count(), $applications->count()];
    }

    private static function words(string $text): int
    {
        return count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }
}
