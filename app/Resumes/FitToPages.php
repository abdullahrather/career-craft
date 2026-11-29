<?php

declare(strict_types=1);

namespace App\Resumes;

use App\Models\Resume;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Smalot\PdfParser\Parser;

/**
 * Finds the largest text size and roomiest spacing at which a CV fits on a number of
 * pages, by making the real PDF: the same one the preview shows and the CV downloads as.
 */
final readonly class FitToPages
{
    public function __construct(private PdfRenderer $pdf) {}

    /**
     * Tries settings from the CV's own down to the smallest text and tightest spacing,
     * halving the range each time, so about six PDFs are made at most.
     *
     * @return array{fits: bool, size: int, spacing: string, pages: int} The setting found, or
     *                                                                   the smallest one's page count when even that doesn't fit.
     *
     * @throws ConnectionException|RequestException When the PDF service isn't running.
     */
    public function find(Resume $resume, int $pages): array
    {
        $candidates = self::candidates($resume->look());
        $counts = [];
        $count = function (int $index) use ($resume, $candidates, &$counts): int {
            return $counts[$index] ??= $this->pages($resume, ...$candidates[$index]);
        };

        $last = count($candidates) - 1;
        if ($count($last) > $pages) {
            return ['fits' => false, ...self::named($candidates[$last]), 'pages' => $counts[$last]];
        }

        // The first candidate that fits: those before it are larger, and don't.
        [$low, $high] = [0, $last];
        while ($low < $high) {
            $middle = intdiv($low + $high, 2);
            $count($middle) <= $pages ? $high = $middle : $low = $middle + 1;
        }

        return ['fits' => true, ...self::named($candidates[$low]), 'pages' => $count($low)];
    }

    /**
     * The CV's own size and spacing first, then each step smaller: by size, then by
     * spacing, ending with the smallest size and tightest spacing.
     *
     * @param  array{size: int, spacing: string}  $look
     * @return list<array{0: int, 1: string}>
     */
    private static function candidates(array $look): array
    {
        $spacings = array_keys(Resume::SPACINGS);
        // From the CV's spacing to the tightest: roomy, normal, compact.
        $tighter = array_reverse(array_slice($spacings, 0, (int) array_search($look['spacing'], $spacings, true) + 1));
        $sizes = array_reverse(array_values(array_filter(Resume::SIZES, fn (int $size): bool => $size <= $look['size'])));

        $candidates = [];
        foreach ($sizes as $size) {
            foreach ($tighter as $spacing) {
                $candidates[] = [$size, $spacing];
            }
        }

        return $candidates;
    }

    private function pages(Resume $resume, int $size, string $spacing): int
    {
        // A copy, so the CV itself only changes once a setting is chosen.
        $copy = clone $resume;
        $copy->settings = [...$resume->settings, 'size' => $size, 'spacing' => $spacing];

        return count((new Parser)->parseContent($this->pdf->render(ResumeDocument::for($copy)))->getPages());
    }

    /**
     * @param  array{0: int, 1: string}  $candidate
     * @return array{size: int, spacing: string}
     */
    private static function named(array $candidate): array
    {
        return ['size' => $candidate[0], 'spacing' => $candidate[1]];
    }
}
