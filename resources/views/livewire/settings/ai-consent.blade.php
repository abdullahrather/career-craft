<section id="ai-consent" class="card flex flex-col gap-3" aria-labelledby="ai-consent-title">
    <h2 id="ai-consent-title" class="card-title">{{ __('AI and your data') }}</h2>
    @if (! $outside)
        <p class="muted text-sm">{{ __('CareerCraft’s AI runs on its own server with Ollama. Your profile, CVs, letters and emails don’t leave it.') }}</p>
    @elseif ($allowedAt === null)
        <p class="text-sm">{{ __('CareerCraft’s AI runs at :provider, outside CareerCraft. AI features send the text they work on, from your profile, CVs, letters, job posts and emails, to :provider. Nothing is sent until you allow it.', ['provider' => $provider]) }}</p>
        @if ($canDecide)
            <button type="button" wire:click="allow" class="button button-primary self-start">{{ __('Allow') }}</button>
        @endif
    @else
        <p class="text-sm">{{ __('You allowed AI features to send your text to :provider on :date.', ['provider' => $provider, 'date' => $allowedAt->translatedFormat('j F Y')]) }}</p>
        @if ($canDecide)
            <button type="button" wire:click="withdraw" wire:confirm="{{ __('Stop sending your text to :provider? AI features stop until you allow it again.', ['provider' => $provider]) }}" class="button self-start">{{ __('Withdraw') }}</button>
        @endif
    @endif
</section>
