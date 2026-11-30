<div class="flex max-w-3xl flex-col gap-6">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold wrap-break-word sm:text-3xl">{{ $ticket->subject }}</h1>
            <p class="muted mt-1 text-sm">{{ __('Opened :date', ['date' => $ticket->created_at->translatedFormat('j M Y, H:i')]) }} · {{ \App\Models\SupportTicket::statuses()[$ticket->status] }}</p>
        </div>
        @if ($ticket->status !== \App\Models\SupportTicket::CLOSED)
            <button type="button" wire:click="close" wire:confirm="{{ __('Close this question? You can still reply later, which opens it again.') }}" class="button">{{ __('Close') }}</button>
        @endif
    </header>

    <ol class="flex flex-col gap-3">
        @foreach ($messages as $message)
            <li wire:key="message-{{ $message->id }}" @class(['rounded-xl p-4 text-sm', 'bg-white border border-stone-200 dark:bg-stone-900 dark:border-stone-800' => ! $message->from_team, 'bg-brand-50 dark:bg-brand-950/40 sm:ml-8' => $message->from_team])>
                <p class="muted text-xs">
                    <span class="font-semibold">{{ $message->from_team ? __(':name from the CareerCraft team', ['name' => $message->author?->name ?? __('Someone')]) : __('You') }}</span>
                    · {{ $message->created_at->translatedFormat('j M Y, H:i') }}
                </p>
                <p class="mt-2 whitespace-pre-line wrap-break-word">{{ $message->body }}</p>
            </li>
        @endforeach
    </ol>

    <form wire:submit="reply" class="card flex flex-col gap-4">
        @if ($ticket->status === \App\Models\SupportTicket::CLOSED)
            <p class="muted text-sm">{{ __('This question is closed. Replying opens it again.') }}</p>
        @endif
        <x-wire.textarea model="body" :label="__('Reply')" rows="4" />
        <button type="submit" class="button button-primary self-start" wire:loading.attr="disabled" wire:target="reply">{{ __('Send') }}</button>
    </form>
</div>
