{{-- One suggested or accepted translation: where it is, the original, the translation, and what can be done with it. --}}
@php
    use App\Models\TailoredChange;

    $accepted = $translation->status === TailoredChange::ACCEPTED;
@endphp
<li wire:key="translation-{{ $translation->id }}-{{ $translation->status }}" x-data="{ editing: false, text: @js((string) $translation->suggestion) }" class="flex flex-col gap-2 py-3 sm:flex-row sm:items-start sm:justify-between">
    <div class="min-w-0 flex-1">
        <p class="muted text-xs font-semibold wrap-break-word">{{ $translation->label }}</p>
        <p class="muted mt-1 text-sm wrap-break-word" lang="{{ $resume->language === 'de' ? 'en' : 'de' }}">{{ $translation->original }}</p>
        <p class="mt-1 text-sm leading-relaxed wrap-break-word" lang="{{ $resume->language }}" x-show="! editing">→ {{ $translation->suggestion }}</p>
        <div x-show="editing" x-cloak class="mt-2">
            <label class="sr-only" for="translation-text-{{ $translation->id }}">{{ __('Your translation') }}</label>
            <textarea id="translation-text-{{ $translation->id }}" x-model="text" rows="3" lang="{{ $resume->language }}" class="w-full"></textarea>
            <div class="mt-2 flex gap-2">
                <button type="button" x-on:click="$wire.acceptEdited({{ $translation->id }}, text)" class="button button-small button-primary">{{ __('Save and accept') }}</button>
                <button type="button" x-on:click="editing = false; text = @js((string) $translation->suggestion)" class="button button-small">{{ __('Cancel') }}</button>
            </div>
        </div>
        @if (! $accepted && ($translation->flags !== [] || ! $translation->checked))
            <div id="translation-facts-{{ $translation->id }}" class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200">
                @if (! $translation->checked)
                    <p>{{ __('This suggestion could not be checked against your profile.') }}</p>
                @else
                    <p class="font-semibold">{{ __('Not in your profile:') }}</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($translation->flags as $flag)
                            <li>“{{ $flag['quote'] }}”</li>
                        @endforeach
                    </ul>
                @endif
                @if ($translation->confirmed)
                    <p class="mt-2 font-semibold">{{ __('Confirmed as true.') }}</p>
                @else
                    <button type="button" wire:click="confirm({{ $translation->id }})" class="button button-small mt-2">{{ __('This is true, I confirm it') }}</button>
                @endif
            </div>
        @endif
    </div>
    <div class="flex shrink-0 flex-wrap items-center gap-2" x-show="! editing">
        @unless ($accepted)
            <button type="button" wire:click="accept({{ $translation->id }})" @disabled($translation->blocked()) @if ($translation->blocked()) aria-describedby="translation-facts-{{ $translation->id }}" @endif class="button button-small button-primary">{{ __('Accept') }}</button>
        @endunless
        <button type="button" x-on:click="editing = true; $nextTick(() => $el.closest('li').querySelector('textarea').focus())" class="button button-small">{{ __('Edit') }}</button>
        <button type="button" wire:click="reject({{ $translation->id }})" class="button button-small">{{ $accepted ? __('Undo') : __('Reject') }}</button>
    </div>
</li>
