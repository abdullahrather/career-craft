<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-3xl font-semibold">{{ __('Portfolio') }}</h1>
        <p class="muted mt-1 text-sm">{{ __('A public page made from your career profile, to link from applications and LinkedIn. It shows what is in your profile now, so it stays up to date without extra work.') }}</p>
    </div>

    <form wire:submit="save" class="card flex flex-col gap-5">
        <div class="field">
            <label for="slug">{{ __('Address') }}</label>
            <span class="flex flex-wrap items-center gap-1">
                <span class="muted text-sm" aria-hidden="true">{{ url('/p') }}/</span>
                <input id="slug" type="text" wire:model="slug" maxlength="40" autocomplete="off" spellcheck="false" class="min-w-0 flex-1" aria-describedby="slug-hint">
            </span>
            <span id="slug-hint" class="field-hint">{{ __('Your page will be at :address followed by this.', ['address' => url('/p').'/']) }} {{ __('Lowercase letters, digits and hyphens.') }}</span>
            @error('slug')
                <span class="field-error" role="alert">{{ $message }}</span>
            @enderror
        </div>

        <fieldset class="flex flex-col gap-2">
            <legend class="text-sm font-semibold">{{ __('On the page') }}</legend>
            <p class="muted text-sm">{{ __('Only what you tick is public. Your salary, notice period and other application details are never shown.') }}</p>
            <div class="mt-1 grid gap-2 sm:grid-cols-2">
                @foreach ($sections as $value => $name)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="shown" value="{{ $value }}">
                        {{ $name }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <label class="field" for="cvVersion">
            <span>{{ __('CV to download') }}</span>
            <select id="cvVersion" wire:model="cvVersion">
                <option value="">{{ __('None') }}</option>
                @foreach ($versions as $version)
                    <option value="{{ $version->id }}">{{ __(':name, version :number', ['name' => $version->name, 'number' => $version->number]) }} · {{ $version->created_at->translatedFormat('j M Y') }}</option>
                @endforeach
            </select>
            <span class="field-hint">{{ $versions->isEmpty() ? __('A CV gets versions when you save one in the CV editor.') : __('Visitors get the PDF of this saved version.') }}</span>
            @error('cvVersion')
                <span class="field-error" role="alert">{{ $message }}</span>
            @enderror
        </label>

        <label class="flex items-center gap-2 text-sm font-semibold">
            <input type="checkbox" wire:model="published">
            {{ __('Publish the page, so anyone with the address can see it') }}
        </label>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="button button-primary" wire:loading.attr="disabled" wire:target="save">{{ __('Save') }}</button>
            @if ($portfolio?->published)
                <a href="{{ route('portfolio.show', ['slug' => $portfolio->slug]) }}" class="link text-sm" target="_blank" rel="noopener">{{ __('Open your page') }} ↗</a>
            @endif
        </div>
        @if (session('saved'))
            <p class="text-sm" role="status">{{ session('saved') }}</p>
        @endif
    </form>
</div>
