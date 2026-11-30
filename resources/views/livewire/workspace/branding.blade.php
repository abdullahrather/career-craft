<div>
    @if ($workspace !== null && $owner)
        <section class="card mt-6 flex max-w-xl flex-col gap-4" aria-labelledby="branding">
            <div>
                <h3 id="branding" class="card-title">{{ __('Your brand') }}</h3>
                <p class="muted mt-1 text-sm">{{ __('Your coaches and candidates see your logo instead of CareerCraft\'s, at the top of every page.') }}</p>
            </div>
            @if ($workspace->logo_path !== null)
                <div class="flex flex-wrap items-center gap-4">
                    <img src="{{ route('workspace.logo', ['v' => md5($workspace->logo_path)]) }}" alt="{{ $workspace->name }}" class="max-h-12 max-w-48">
                    <button type="button" wire:click="remove" class="link text-sm">{{ __('Remove the logo') }}</button>
                </div>
            @endif
            <form wire:submit="save" class="flex flex-col gap-3">
                <label class="field" for="logo">
                    <span>{{ $workspace->logo_path !== null ? __('Change the logo') : __('Logo') }}</span>
                    <input id="logo" type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" @error('logo') aria-invalid="true" aria-describedby="logo-error" @enderror>
                    <span class="field-hint">{{ __('PNG, JPEG or WebP, up to 1 MB. A wide logo on a transparent background works best.') }}</span>
                    @error('logo') <span id="logo-error" class="field-error">{{ $message }}</span> @enderror
                </label>
                <button type="submit" class="button self-start" wire:loading.attr="disabled" wire:target="save,logo">{{ __('Save the logo') }}</button>
            </form>
        </section>
    @endif
</div>
