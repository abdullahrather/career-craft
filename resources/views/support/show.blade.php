<x-layouts.app :title="$ticket->subject">
    <a href="{{ route('support') }}" class="link text-sm" wire:navigate>← {{ __('Support') }}</a>

    <div class="mt-3">
        <livewire:support.thread :ticket-id="$ticket->id" />
    </div>
</x-layouts.app>
