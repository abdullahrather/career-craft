<?php

declare(strict_types=1);

use App\Ai\Agents\CvReader;
use App\Ai\Agents\ProviderCheck;
use App\Ai\AiLimitReached;
use App\Ai\AiRunner;
use App\Ai\AiSettings;
use App\Http\Controllers\ImpersonationController;
use App\Livewire\Profile\Import;
use App\Livewire\Settings\AiConsent;
use App\Models\User;
use App\Workspaces\Coaching;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

/** The admin has chosen Anthropic, outside CareerCraft. */
function outsideAi(): void
{
    (new AiSettings(provider: 'anthropic'))->save();
}

const CONSENT_NEEDED = 'CareerCraft’s AI runs at Anthropic (Claude), outside CareerCraft. To use it, allow this under “AI and your data” in your settings.';

it('asks nothing with the local Ollama', function (): void {
    ProviderCheck::fake(['Hello']);
    $user = User::factory()->create();

    expect(app(AiRunner::class)->limitReached($user))->toBeNull()
        ->and((string) app(AiRunner::class)->prompt(new ProviderCheck, 'Hello', $user, 'tailor_cv'))->toBe('Hello');
    Livewire::actingAs($user)->test(AiConsent::class)
        ->assertSee('CareerCraft’s AI runs on its own server with Ollama.')->assertDontSee('Allow');
});

it('sends nobody’s text to an outside provider before they allow it', function (): void {
    outsideAi();
    ProviderCheck::fake(['Hello']);
    $user = User::factory()->create();

    expect(app(AiRunner::class)->limitReached($user))->toBe(CONSENT_NEEDED)
        ->and(fn () => app(AiRunner::class)->prompt(new ProviderCheck, 'My CV', $user, 'tailor_cv'))->toThrow(AiLimitReached::class, CONSENT_NEEDED);
    ProviderCheck::assertNeverPrompted();
});

it('tells the person in an AI feature why it’s refused and where to allow it', function (): void {
    outsideAi();
    CvReader::fake([['personal' => ['headline' => 'Designer']]]);
    $lines = ['Lena Brandt', 'Product designer at Hafenblick Studio in Hamburg since 2021', 'Figma, user research, design systems and workshops for logistics teams'];

    Livewire::actingAs(User::factory()->create())->test(Import::class)
        ->set('cv', UploadedFile::fake()->createWithContent('cv.pdf', pdfWith($lines)))
        ->assertHasErrors(['cv' => CONSENT_NEEDED]);
    CvReader::assertNeverPrompted();
});

it('lets the person allow the provider, and withdraw it again', function (): void {
    outsideAi();
    ProviderCheck::fake(['Hello', 'Hello']);
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(AiConsent::class)
        ->assertSee('AI features send the text they work on')
        ->call('allow')
        ->assertSee('You allowed AI features to send your text to Anthropic (Claude) on');
    expect($user->refresh()->ai_consent_to)->toBe('anthropic')
        ->and($user->ai_consent_at)->not->toBeNull()
        ->and((string) app(AiRunner::class)->prompt(new ProviderCheck, 'My CV', $user, 'tailor_cv'))->toBe('Hello');

    Livewire::actingAs($user)->test(AiConsent::class)->call('withdraw')->assertSee('Allow');
    expect(app(AiRunner::class)->limitReached($user->refresh()))->toBe(CONSENT_NEEDED);
});

it('asks again when the admin moves to another provider or address', function (): void {
    outsideAi();
    $user = User::factory()->create();
    Livewire::actingAs($user)->test(AiConsent::class)->call('allow');

    (new AiSettings(provider: 'openai-compatible', compatibleUrl: 'https://llm.example.com/v1', models: ['openai-compatible' => 'gpt-oss']))->save();
    expect(app(AiRunner::class)->limitReached($user->refresh()))->toContain('runs at llm.example.com');

    Livewire::actingAs($user)->test(AiConsent::class)->call('allow');
    expect($user->refresh()->ai_consent_to)->toBe('openai-compatible:llm.example.com');

    (new AiSettings(provider: 'openai-compatible', compatibleUrl: 'https://other.example.net/v1', models: ['openai-compatible' => 'gpt-oss']))->save();
    expect(app(AiRunner::class)->limitReached($user->refresh()))->toContain('runs at other.example.net');
});

it('lets the admin check the provider answers, which sends nobody’s text', function (): void {
    outsideAi();
    ProviderCheck::fake(['I am working.']);

    expect((string) app(AiRunner::class)->prompt(new ProviderCheck, 'Are you working?', User::factory()->create(), 'provider_check'))->toBe('I am working.');
});

it('can’t be given by a coach in the account or an admin signed in as the person', function (): void {
    outsideAi();
    $user = User::factory()->create();

    $this->actingAs($user)->withSession([Coaching::SESSION_KEY => 99]);
    Livewire::test(AiConsent::class)->assertForbidden();
    $this->withSession([Coaching::SESSION_KEY => null, ImpersonationController::SESSION_KEY => 1]);
    Livewire::test(AiConsent::class)->call('allow')->assertForbidden();

    expect($user->refresh()->ai_consent_to)->toBeNull();
});

it('refuses allow() from a coach who started coaching after the card loaded', function (): void {
    outsideAi();
    $user = User::factory()->create();
    $card = Livewire::actingAs($user)->test(AiConsent::class);

    session()->put(Coaching::SESSION_KEY, 99);
    $card->call('allow')->assertForbidden();

    expect($user->refresh()->ai_consent_to)->toBeNull();
});

it('still shows the settings page to an admin signed in as the person, without the consent button', function (): void {
    outsideAi();
    $user = User::factory()->create();

    $this->actingAs($user)->withSession([ImpersonationController::SESSION_KEY => 1])->get(route('settings'))->assertOk()
        ->assertSee('AI and your data')->assertSee('AI features send the text they work on')
        ->assertDontSee('wire:click="allow"', false);
});
