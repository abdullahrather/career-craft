<section class="card mb-6 flex flex-col gap-4" aria-labelledby="coaching-notes">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 id="coaching-notes" class="card-title">{{ __('Coaching notes') }}</h2>
        @if ($answered > 0)
            <p class="muted text-xs">{{ trans_choice('{1} 1 note answered|[2,*] :count notes answered', $answered, ['count' => $answered]) }}</p>
        @endif
    </div>
    @error('notes') <p class="alert" role="alert">{{ $message }}</p> @enderror

    @if ($open->isEmpty())
        <p class="muted text-sm">{{ $coaching ? __('No open notes. Add one below.') : __('No open notes from your coach.') }}</p>
    @else
        <ul class="flex flex-col gap-3">
            @foreach ($open as $note)
                <li wire:key="note-{{ $note->id }}" class="rounded-xl bg-stone-50 p-3 text-sm dark:bg-stone-950">
                    <p class="muted text-xs">
                        <span class="font-semibold">{{ $note->author?->name ?? __('A former coach') }}</span>
                        · {{ $note->label ?? __('The whole document') }}
                        · {{ $note->created_at->translatedFormat('j M Y') }}
                    </p>
                    @if ($note->kind === \App\Models\ReviewNote::SUGGESTION)
                        <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-stone-500">{{ __('Suggested wording') }}</p>
                        <p class="mt-1 whitespace-pre-line wrap-break-word text-stone-500 line-through dark:text-stone-400">{{ $note->original }}</p>
                        <p class="mt-1 whitespace-pre-line wrap-break-word">{{ $note->body }}</p>
                    @else
                        @if ($note->original !== null)
                            <p class="muted mt-2 border-l-2 border-stone-300 pl-2 wrap-break-word dark:border-stone-700">{{ \Illuminate\Support\Str::limit($note->original, 200) }}</p>
                        @endif
                        <p class="mt-2 whitespace-pre-line wrap-break-word">{{ $note->body }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap gap-2">
                        @if ($coaching)
                            @if ($note->author_id === \App\Workspaces\Coaching::coach()?->id)
                                <button type="button" wire:click="remove({{ $note->id }})" class="link text-xs">{{ __('Take back') }}</button>
                            @endif
                        @elseif ($note->kind === \App\Models\ReviewNote::SUGGESTION)
                            <button type="button" wire:click="accept({{ $note->id }})" class="button button-primary">{{ __('Accept') }}</button>
                            <button type="button" wire:click="reject({{ $note->id }})" class="button">{{ __('Reject') }}</button>
                        @else
                            <button type="button" wire:click="done({{ $note->id }})" class="button">{{ __('Done') }}</button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($coaching)
        <form wire:submit="add" class="flex flex-col gap-3 border-t border-stone-200 pt-4 dark:border-stone-800">
            <fieldset class="flex flex-wrap gap-x-5 gap-y-2">
                <legend class="sr-only">{{ __('Kind') }}</legend>
                <label class="flex items-center gap-2 text-sm"><input type="radio" wire:model.live="kind" value="{{ \App\Models\ReviewNote::COMMENT }}"> {{ __('Comment') }}</label>
                <label class="flex items-center gap-2 text-sm"><input type="radio" wire:model.live="kind" value="{{ \App\Models\ReviewNote::SUGGESTION }}"> {{ __('Suggest new wording') }}</label>
            </fieldset>
            <label class="field" for="note-target">
                <span>{{ __('About') }}</span>
                <select id="note-target" wire:model.live="target">
                    <option value="">{{ __('The whole document') }}</option>
                    @foreach ($texts as $text)
                        <option value="{{ $text['key'] }}">{{ $text['label'] }}: {{ \Illuminate\Support\Str::limit($text['text'], 70) }}</option>
                    @endforeach
                </select>
                @error('target') <span class="field-error">{{ $message }}</span> @enderror
            </label>
            <x-wire.textarea model="wording" :label="$kind === \App\Models\ReviewNote::SUGGESTION ? __('New wording') : __('Note')" rows="4" />
            <button type="submit" class="button button-primary self-start" wire:loading.attr="disabled" wire:target="add">{{ __('Add the note') }}</button>
        </form>
    @endif
</section>
