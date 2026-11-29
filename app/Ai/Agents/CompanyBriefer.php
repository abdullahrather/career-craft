<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use App\Ai\OllamaOptions;
use App\Ai\Prompts;
use App\Models\JobPost;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;

/**
 * Writes a short brief about the company and the job from one job post, to read before an
 * interview: what the company does, the role, what they look for and questions to ask them.
 * It gets the post only, so it needs no facts from the candidate's profile.
 */
#[Temperature(0)]
final class CompanyBriefer implements Agent, HasProviderOptions, HasStructuredOutput
{
    use Promptable;

    public function __construct(private JobPost $post) {}

    /** The job, each part marked off as data, then the language. */
    public function input(): string
    {
        $mark = function (string $value): string {
            // Until nothing changes: removing one marker can join the rest of a nested one.
            do {
                $before = $value;
                $value = (string) preg_replace('/<\/?(?:job|company|post)>/i', '', $value);
            } while ($value !== $before);

            return $value;
        };
        $post = $this->post;

        return '<job>'.$mark($post->title).'</job>'
            ."\n<company>".$mark($post->company).'</company>'
            ."\n<post>\n".$mark(Str::limit((string) $post->text, InterviewQuestioner::POST_LENGTH))."\n</post>"
            ."\n\nWrite in ".($post->language === 'de' ? 'German' : 'English').'.';
    }

    public function instructions(): string
    {
        return Prompts::get('company-brief');
    }

    /** Room for a long post and the answer, as for reading the post. */
    public function providerOptions(Lab|string $provider): array
    {
        return OllamaOptions::for($provider, 16384);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'company' => $schema->string()->required(),
            'role' => $schema->string()->required(),
            'looking_for' => $schema->array()->items($schema->string())->required(),
            'questions' => $schema->array()->items($schema->string())->required(),
        ];
    }
}
