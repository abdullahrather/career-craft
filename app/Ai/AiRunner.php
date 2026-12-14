<?php

declare(strict_types=1);

namespace App\Ai;

use App\Billing\Plans;
use App\Models\AiUsage;
use App\Models\User;
use Laravel\Ai\AiManager;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Exceptions\FailoverableException;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Files\File;
use Laravel\Ai\Responses\AgentResponse;
use Laravel\Ai\Responses\Data\Usage;
use Laravel\Ai\Streaming\Events\TextDelta;
use Throwable;

/**
 * Every AI request in the app goes through here: it checks the person allowed an outside
 * provider, and their daily and plan limits,
 * uses the provider and model the admin chose, retries when the provider is briefly
 * unavailable, and records the tokens and cost.
 */
final class AiRunner
{
    /** Tries for a dropped connection, an overloaded provider or a rate limit. */
    private const int ATTEMPTS = 3;

    /** @param  array<int, File>  $attachments  Files the model reads along with the prompt. */
    public function prompt(Agent $agent, string $prompt, ?User $user, string $feature, array $attachments = []): AgentResponse
    {
        $settings = $this->prepare($user, $feature);

        $response = retry(
            self::ATTEMPTS,
            fn (): AgentResponse => $agent->prompt($prompt, $attachments, provider: $settings->provider, model: $settings->model(), timeout: $settings->timeout),
            fn (int $attempt): int => $attempt * 2000,
            fn (Throwable $exception): bool => self::retryable($exception),
        );
        $this->record($settings, $user, $feature, $response->usage);

        return $response;
    }

    /**
     * Hands each piece of the answer to $onText as it arrives, and returns the whole
     * answer. Not retried: part of it may already be on the person's screen.
     *
     * @param  callable(string): void  $onText
     */
    public function stream(Agent $agent, string $prompt, ?User $user, string $feature, callable $onText): string
    {
        $settings = $this->prepare($user, $feature);
        $stream = $agent->stream($prompt, provider: $settings->provider, model: $settings->model(), timeout: $settings->timeout);

        $text = '';
        foreach ($stream as $event) {
            if ($event instanceof TextDelta) {
                $text .= $event->delta;
                $onText($event->delta);
            }
        }
        $this->record($settings, $user, $feature, $stream->usage);

        return $text;
    }

    /** Tokens the person may still use today, or null when there's no limit. */
    public function remaining(User $user): ?int
    {
        $limit = AiSettings::current()->dailyTokens;

        return $limit > 0 ? max(0, $limit - AiUsage::tokensToday($user)) : null;
    }

    /**
     * Why the person can't use the AI now (an outside provider they haven't allowed, today's
     * tokens or the month's credits), or null when they can.
     */
    public function limitReached(User $user): ?string
    {
        return $this->consentNeeded($user) ?? $this->allowanceReached($user);
    }

    /** With an outside provider, nobody's text goes to it until they've allowed that provider. */
    public function consentNeeded(User $user): ?string
    {
        $settings = AiSettings::current();
        $destination = $settings->destination();
        if ($destination === null || $user->ai_consent_to === $destination) {
            return null;
        }

        return __('CareerCraft’s AI runs at :provider, outside CareerCraft. To use it, allow this under “AI and your data” in your settings.', ['provider' => $settings->destinationName()]);
    }

    /** US dollars for a request's tokens, at the prices set for its provider. */
    public static function cost(AiSettings $settings, int $inputTokens, int $outputTokens): float
    {
        [$input, $output] = $settings->price();

        return round(($inputTokens * $input + $outputTokens * $output) / 1_000_000, 6);
    }

    private function allowanceReached(User $user): ?string
    {
        if ($this->remaining($user) === 0) {
            return (new AiLimitReached)->getMessage();
        }

        return Plans::aiCreditsReached($user);
    }

    private function prepare(?User $user, string $feature): AiSettings
    {
        // The admin's check that the provider answers sends nobody's text, so needs no consent.
        $reached = match (true) {
            $user === null => null,
            $feature === 'provider_check' => $this->allowanceReached($user),
            default => $this->limitReached($user),
        };
        if ($reached !== null) {
            throw new AiLimitReached($reached);
        }

        $settings = AiSettings::current();
        // The address of an OpenAI-compatible API is set in the app, not in .env.
        config(['ai.providers.openai-compatible.url' => $settings->compatibleUrl]);
        app(AiManager::class)->purge($settings->provider);

        return $settings;
    }

    private function record(AiSettings $settings, ?User $user, string $feature, ?Usage $usage): void
    {
        $input = $usage === null ? 0 : $usage->inputTokens;
        $output = $usage === null ? 0 : $usage->outputTokens;

        AiUsage::query()->create([
            'user_id' => $user?->id,
            'feature' => $feature,
            'provider' => $settings->provider,
            'model' => $settings->model(),
            'input_tokens' => $input,
            'output_tokens' => $output,
            'cost' => self::cost($settings, $input, $output),
        ]);
    }

    private static function retryable(Throwable $exception): bool
    {
        // Running out of credit won't fix itself in a few seconds.
        return $exception instanceof FailoverableException && ! $exception instanceof InsufficientCreditsException;
    }
}
