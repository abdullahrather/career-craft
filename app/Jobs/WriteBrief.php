<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Ai\Agents\CompanyBriefer;
use App\Ai\AiLimitReached;
use App\Ai\AiRunner;
use App\Models\Application;
use App\Models\JobPost;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Throwable;

/**
 * Has the AI write a company brief from an application's analysed job post, in the post's
 * language, and keeps it with the application to read before an interview.
 */
final class WriteBrief implements ShouldQueue
{
    use Queueable;

    /** The most items kept in each list. */
    public const int COUNT = 5;

    public int $tries = 1;

    /** Room for a long post at the longest AI timeout. */
    public int $timeout = 600;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Application $application) {}

    public function handle(AiRunner $ai): void
    {
        $application = $this->application;
        $post = $application->jobPost;
        if ($post === null || $post->status !== JobPost::READY) {
            $application->update(['brief_status' => 'failed']);

            return;
        }

        $agent = new CompanyBriefer($post);
        try {
            $response = $ai->prompt($agent, $agent->input(), $application->user, 'company_brief');
        } catch (Throwable $exception) {
            if (! $exception instanceof AiLimitReached) {
                report($exception);
            }
            $application->update(['brief_status' => 'failed']);

            return;
        }

        $written = $response instanceof StructuredAgentResponse ? $response->toArray() : [];
        // A number the post doesn't contain, such as a founding year or a headcount, was made up.
        preg_match_all('/\d+/', (string) $post->text, $found);
        $stated = fn (string $text): bool => preg_match_all('/\d+/', $text, $numbers) === 0 || array_diff($numbers[0], $found[0]) === [];
        $text = function (mixed $value) use ($stated): string {
            $sentences = preg_split('/(?<=[.!?])\s+/', is_string($value) ? trim($value) : '') ?: [];

            return Str::limit(implode(' ', array_filter($sentences, fn (string $sentence): bool => $sentence !== '' && $stated($sentence))), 600, '');
        };
        $list = function (mixed $value) use ($stated): array {
            $items = [];
            foreach (is_array($value) ? $value : [] as $item) {
                $item = is_string($item) ? Str::limit(trim($item), 300, '') : '';
                if ($item !== '' && $stated($item)) {
                    $items[] = $item;
                }
            }

            return array_slice($items, 0, self::COUNT);
        };
        $brief = [
            'company' => $text($written['company'] ?? null),
            'role' => $text($written['role'] ?? null),
            'looking_for' => $list($written['looking_for'] ?? null),
            'questions' => $list($written['questions'] ?? null),
        ];

        $application->update($brief['role'] === '' && $brief['looking_for'] === [] && $brief['questions'] === []
            ? ['brief_status' => 'failed']
            : ['brief_status' => 'ready', 'brief' => $brief]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->application->update(['brief_status' => 'failed']);
    }
}
