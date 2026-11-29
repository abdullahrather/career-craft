<x-layouts.app :title="__('Company brief: :title', ['title' => $application->title])">
    <a href="{{ route('applications.show', ['id' => $application->id]) }}" class="link text-sm print:hidden" wire:navigate>← {{ $application->title }}</a>

    <div class="mt-3">
        <livewire:applications.brief :id="$application->id" />
    </div>
</x-layouts.app>
