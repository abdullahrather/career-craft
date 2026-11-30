<x-layouts.app :title="__('Workspace')">
    <header class="max-w-2xl">
        <h1 class="text-3xl font-semibold sm:text-4xl">{{ __('Workspace') }}</h1>
        <p class="muted mt-2">{{ __('The candidates you look after. Open one to work in their profile, CVs, letters and applications, then come back here.') }}</p>
    </header>

    <div class="mt-6">
        <livewire:workspace.manage />
        <livewire:workspace.shared />
        <livewire:workspace.branding />
    </div>
</x-layouts.app>
