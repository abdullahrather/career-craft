<section class="card mb-6 flex flex-col gap-4" aria-labelledby="workspace-templates">
    <div>
        <h2 id="workspace-templates" class="card-title">{{ __('Workspace templates') }}</h2>
        <p class="muted mt-1 text-sm">{{ __('Share this CV\'s look with your workspace, or use one saved from another candidate\'s CV. Only the look changes, never the content.') }}</p>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        @if ($templates->isNotEmpty())
            <form wire:submit="apply" class="flex flex-col gap-3">
                <label class="field" for="workspace-template">
                    <span>{{ __('Use a template') }}</span>
                    <select id="workspace-template" wire:model="templateId">
                        <option value="">{{ __('Choose…') }}</option>
                        @foreach ($templates as $template)
                            <option value="{{ $template->id }}">{{ $template->name }}</option>
                        @endforeach
                    </select>
                    @error('templateId') <span class="field-error">{{ $message }}</span> @enderror
                </label>
                <button type="submit" class="button self-start" wire:loading.attr="disabled" wire:target="apply">{{ __('Apply') }}</button>
            </form>
        @endif
        <form wire:submit="save" class="flex flex-col gap-3">
            <x-wire.input model="name" :label="__('Save this look as')" :hint="__('For example: developer, two pages')" maxlength="120" />
            <button type="submit" class="button self-start" wire:loading.attr="disabled" wire:target="save">{{ __('Save') }}</button>
        </form>
    </div>
</section>
