@php
    use App\Models\TailoredChange;

    $language = $resume->language === 'de' ? __('German') : __('English');
    $waiting = $translations->where('status', TailoredChange::WAITING)->count();
    $ready = $translations->where('status', TailoredChange::READY);
    $accepted = $translations->where('status', TailoredChange::ACCEPTED);
    $failed = $translations->where('status', TailoredChange::FAILED);
    $kept = $translations->where('status', TailoredChange::UNCHANGED);
@endphp

{{-- Shown while there is something to translate or review; a CV whose content is already in its language has no card. --}}
<div>
    @if ($pending > 0 || $waiting > 0 || $ready->isNotEmpty() || $accepted->isNotEmpty() || $failed->isNotEmpty() || $kept->isNotEmpty())
        <section class="card mb-6" aria-labelledby="translation-title" @if ($waiting > 0) wire:poll.3s @endif>
            <h2 id="translation-title" class="card-title">{{ __('Content in :language', ['language' => $language]) }}</h2>
            <p class="muted mt-1 text-sm">{{ __('The headings follow the CV\'s language by themselves. The AI can translate your own texts too: each suggestion is yours to accept, edit or reject. Translations show on this CV only; your profile stays as it is.') }}</p>

            @error('translation')
                <p class="field-error mt-3 text-sm" role="alert">{{ $message }}</p>
            @enderror

            <div aria-live="polite">
                @if ($waiting > 0)
                    <p class="mt-4 flex items-center gap-2 text-sm" role="status">
                        <span class="size-4 shrink-0 animate-spin rounded-full border-2 border-brand-600 border-t-transparent" aria-hidden="true"></span>
                        {{ trans_choice('{1} Translating and checking one more text…|[2,*] Translating and checking :count more texts…', $waiting) }}
                    </p>
                @elseif ($pending > 0)
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-stone-50 p-3 dark:bg-stone-950">
                        <p class="text-sm">{{ trans_choice('{1} One text on this CV is not in :language yet.|[2,*] :count texts on this CV are not in :language yet.', $pending, ['language' => $language]) }}</p>
                        <button type="button" wire:click="translate" wire:loading.attr="disabled" class="button button-small button-primary">{{ __('Translate to :language', ['language' => $language]) }}</button>
                    </div>
                @elseif ($ready->isEmpty() && $failed->isEmpty())
                    <p class="notice mt-4" role="status">{{ __('All texts on this CV are in :language.', ['language' => $language]) }}</p>
                @endif

                @if ($failed->isNotEmpty())
                    <p class="alert mt-4">
                        {{ $failed->contains('error', 'limit') ? __('You have reached your AI limit. Settings shows when it starts again.') : __('Some texts could not be translated. Translate again to retry them.') }}
                    </p>
                @endif

                @if ($ready->isNotEmpty())
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold">{{ trans_choice('{1} One suggestion|[2,*] :count suggestions', $ready->count()) }}</p>
                        @if ($ready->count() > 1)
                            <button type="button" wire:click="acceptAll" class="button button-small button-primary">{{ __('Accept all') }}</button>
                        @endif
                    </div>
                @endif

                {{-- Only what still needs a decision; accepted ones move to their own list below. --}}
                @if ($ready->isNotEmpty())
                    <ul class="mt-2 divide-y divide-stone-200 dark:divide-stone-800">
                        @foreach ($ready as $translation)
                            @include('livewire.resumes.translation-item', ['translation' => $translation, 'resume' => $resume])
                        @endforeach
                    </ul>
                @endif

                {{-- wire:ignore.self keeps a list open while something in it is edited or undone. --}}
                @if ($accepted->isNotEmpty())
                    <details wire:ignore.self class="mt-4 rounded-xl border border-stone-200 px-3 py-2 dark:border-stone-800">
                        <summary class="cursor-pointer text-sm font-semibold">{{ trans_choice('{1} One translation accepted|[2,*] :count translations accepted', $accepted->count()) }}</summary>
                        <ul class="mt-2 divide-y divide-stone-200 dark:divide-stone-800">
                            @foreach ($accepted as $translation)
                                @include('livewire.resumes.translation-item', ['translation' => $translation, 'resume' => $resume])
                            @endforeach
                        </ul>
                    </details>
                @endif

                {{-- The AI keeps what it takes to be in the language already, such as English job titles; it can be wrong, so these can be edited too. --}}
                @if ($kept->isNotEmpty() && $waiting === 0)
                    <details wire:ignore.self class="mt-4 rounded-xl border border-stone-200 px-3 py-2 dark:border-stone-800">
                        <summary class="cursor-pointer text-sm font-semibold">{{ trans_choice('{1} One text was kept as it was|[2,*] :count texts were kept as they were', $kept->count()) }}</summary>
                        <p class="muted mt-1 text-sm">{{ __('The AI found these already fit a CV in :language. Edit any that should change.', ['language' => $language]) }}</p>
                        <ul class="mt-2 divide-y divide-stone-200 dark:divide-stone-800">
                            @foreach ($kept as $translation)
                                <li wire:key="translation-{{ $translation->id }}-kept" x-data="{ editing: false, text: @js($translation->original) }" class="flex flex-col gap-2 py-2 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0 flex-1">
                                        <p class="muted text-xs font-semibold wrap-break-word">{{ $translation->label }}</p>
                                        <p class="mt-1 text-sm wrap-break-word" x-show="! editing">{{ $translation->original }}</p>
                                        <div x-show="editing" x-cloak class="mt-2">
                                            <label class="sr-only" for="translation-text-{{ $translation->id }}">{{ __('Your translation') }}</label>
                                            <textarea id="translation-text-{{ $translation->id }}" x-model="text" rows="2" lang="{{ $resume->language }}" class="w-full"></textarea>
                                            <div class="mt-2 flex gap-2">
                                                <button type="button" x-on:click="$wire.acceptEdited({{ $translation->id }}, text)" class="button button-small button-primary">{{ __('Save and accept') }}</button>
                                                <button type="button" x-on:click="editing = false; text = @js($translation->original)" class="button button-small">{{ __('Cancel') }}</button>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" x-show="! editing" x-on:click="editing = true; $nextTick(() => $el.closest('li').querySelector('textarea').focus())" class="button button-small shrink-0 self-start">{{ __('Edit') }}</button>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </div>
        </section>
    @endif
</div>
