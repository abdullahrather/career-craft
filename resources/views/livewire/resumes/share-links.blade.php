<section class="card" aria-labelledby="cv-share-links">
    <h2 id="cv-share-links" class="card-title">{{ __('Share links') }}</h2>
    <p class="muted mt-1 text-sm">{{ __('Make a private link to a saved version for each person you send it to. You see how often each link was opened. Your own opens don\'t count.') }}</p>

    @if ($versions->isEmpty())
        <p class="muted mt-3 text-sm">{{ __('Save a version first, then share it here.') }}</p>
    @else
        <form wire:submit="create" class="mt-4 flex flex-col gap-3">
            <label class="field" for="share-label">
                <span>{{ __('Who it is for') }}</span>
                <input id="share-label" type="text" wire:model="label" maxlength="100" placeholder="{{ __('Recruiter at Nordwind') }}">
                @error('label')
                    <span class="field-error" role="alert">{{ $message }}</span>
                @enderror
            </label>
            <div class="flex flex-wrap items-end gap-3">
                <label class="field" for="share-version">
                    <span>{{ __('Version') }}</span>
                    <select id="share-version" wire:model="versionId">
                        @foreach ($versions as $version)
                            <option value="{{ $version->id }}">{{ __('Version :number', ['number' => $version->number]) }}</option>
                        @endforeach
                    </select>
                    @error('versionId')
                        <span class="field-error" role="alert">{{ $message }}</span>
                    @enderror
                </label>
                <button type="submit" class="button">{{ __('Make a link') }}</button>
            </div>
        </form>
    @endif

    @if ($links->isNotEmpty())
        <ul class="mt-4 flex flex-col gap-3">
            @foreach ($links as $link)
                <li wire:key="share-link-{{ $link->id }}" class="rounded-xl border border-stone-200 p-3 text-sm dark:border-stone-800">
                    <p class="font-semibold">{{ $link->label }} <span class="muted font-normal">· {{ __('Version :number', ['number' => $link->resumeVersion->number]) }}</span></p>
                    <p class="mt-1">
                        {{ trans_choice('{0} Not opened yet|{1} Opened once|{2} Opened twice|[3,*] Opened :count times', $link->views) }}
                        @if ($link->last_viewed_at !== null)
                            <span class="muted">· {{ __('last on :date', ['date' => $link->last_viewed_at->translatedFormat('j M Y, H:i')]) }}</span>
                        @endif
                    </p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <code class="min-w-0 break-all rounded bg-stone-100 px-2 py-1 text-xs dark:bg-stone-900">{{ route('share-links.show', $link->token) }}</code>
                        <x-copy-button :text="route('share-links.show', $link->token)" :label="__('Copy the link for :label', ['label' => $link->label])" />
                        <button type="button" wire:click="delete({{ $link->id }})" wire:confirm="{{ __('Delete this link? Anyone who has it can no longer open the CV.') }}" class="button button-small">{{ __('Delete') }}</button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
