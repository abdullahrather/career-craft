<x-layouts.app :title="__('Support')">
    <header class="max-w-2xl">
        <h1 class="text-3xl font-semibold sm:text-4xl">{{ __('Support') }}</h1>
        <p class="muted mt-2">{{ __('Ask the team anything about CareerCraft. You get the answer here and by email.') }}</p>
    </header>

    <div class="mt-6">
        <livewire:support.tickets />
    </div>
</x-layouts.app>
