<section class="card flex flex-col gap-4" aria-labelledby="feedback">
    <div>
        <h2 id="feedback" class="card-title">{{ __('Send feedback') }}</h2>
        <p class="muted mt-1 text-sm">{{ __('Tell the team what you would change or what you like. The team reads everything, but doesn\'t answer feedback: for a question, ask above.') }}</p>
    </div>
    <form wire:submit="send" class="flex flex-col gap-4">
        <fieldset class="flex flex-wrap gap-x-5 gap-y-2">
            <legend class="sr-only">{{ __('Kind') }}</legend>
            @foreach ($kinds as $value => $label)
                <label class="flex items-center gap-2 text-sm">
                    <input type="radio" wire:model="kind" value="{{ $value }}">
                    {{ $label }}
                </label>
            @endforeach
        </fieldset>
        <x-wire.textarea model="message" :label="__('Your feedback')" rows="3" />
        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="button" wire:loading.attr="disabled" wire:target="send">{{ __('Send feedback') }}</button>
            @if ($sent)
                <p class="text-sm text-brand-700 dark:text-brand-300" role="status">{{ __('Thank you! The team will read it.') }}</p>
            @endif
        </div>
    </form>
</section>
