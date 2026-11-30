<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Ai\Agents\Writer;
use App\Ai\AiLimitReached;
use App\Ai\AiRunner;
use App\Ai\FactGuard;
use App\Ai\ProfileFacts;
use App\Models\ResumeTranslation;
use App\Models\TailoredChange;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Throwable;

/**
 * Has the AI translate one text of a CV into the CV's language, then has the fact guard
 * check the translation against the profile. One job per text, like tailoring, so the
 * candidate sees the first translations while the rest are written.
 */
#[DeleteWhenMissingModels]
final class TranslateText implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Room for three tries of the translation and of each fact check, at the longest AI timeout. */
    public int $timeout = 600;

    public function __construct(public ResumeTranslation $translation) {}

    public function handle(AiRunner $ai, FactGuard $guard): void
    {
        $translation = $this->translation;
        if ($translation->status !== TailoredChange::WAITING) {
            return;
        }
        $user = $translation->resume->user;
        $writer = new Writer('translate', $translation->language === 'de' ? 'German' : 'English');

        try {
            $response = $ai->prompt($writer, $writer->input($translation->original), $user, 'translate_cv');
            $answer = $response instanceof StructuredAgentResponse ? ($response->toArray()['text'] ?? null) : null;
            $suggestion = is_string($answer) ? trim($answer) : '';
            if ($suggestion === '' || $suggestion === $translation->original) {
                $translation->update(['status' => TailoredChange::UNCHANGED]);

                return;
            }

            // When the guard can't run, the translation is marked as unchecked rather than passed.
            try {
                $profile = $user->careerProfile()->load(['experiences', 'educations', 'projects', 'skills', 'certifications', 'languages']);
                $flags = $guard->check($suggestion, ProfileFacts::text($profile)."\nText being translated: {$translation->original}", $user, ProfileFacts::jobs($profile));
                $checked = true;
            } catch (AiLimitReached $exception) {
                throw $exception;
            } catch (Throwable $exception) {
                report($exception);
                $flags = [];
                $checked = false;
            }
        } catch (AiLimitReached) {
            $this->markFailed('limit');

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->markFailed('ai');

            return;
        }

        $translation->update(['status' => TailoredChange::READY, 'suggestion' => $suggestion, 'flags' => $flags, 'checked' => $checked]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->markFailed('ai');
    }

    private function markFailed(string $reason): void
    {
        $this->translation->update(['status' => TailoredChange::FAILED, 'error' => $reason]);
    }
}
