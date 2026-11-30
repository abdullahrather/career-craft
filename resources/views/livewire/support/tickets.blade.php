<div class="grid gap-6 lg:grid-cols-2">
    <section class="card flex flex-col gap-4" aria-labelledby="new-ticket">
        <h2 id="new-ticket" class="card-title">{{ __('Ask a question') }}</h2>
        <form wire:submit="send" class="flex flex-col gap-4">
            <x-wire.input model="subject" :label="__('Subject')" maxlength="{{ \App\Models\SupportTicket::SUBJECT_MAX }}" />
            <x-wire.textarea model="body" :label="__('Message')" rows="6" :hint="__('What you tried and what happened helps the team answer quickly.')" />
            <button type="submit" class="button button-primary self-start" wire:loading.attr="disabled" wire:target="send">{{ __('Send') }}</button>
        </form>
    </section>

    <section class="card flex flex-col gap-4" aria-labelledby="your-tickets">
        <h2 id="your-tickets" class="card-title">{{ __('Your questions') }}</h2>
        @if ($tickets->isEmpty())
            <p class="muted text-sm">{{ __('None yet.') }}</p>
        @else
            <ul class="flex flex-col divide-y divide-stone-200 dark:divide-stone-800">
                @foreach ($tickets as $ticket)
                    <li wire:key="ticket-{{ $ticket->id }}" class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <a href="{{ route('support.show', ['id' => $ticket->id]) }}" class="link wrap-break-word" wire:navigate>{{ $ticket->subject }}</a>
                            <p class="muted text-xs">{{ $ticket->last_message_at->translatedFormat('j M Y, H:i') }}</p>
                        </div>
                        <span @class(['badge shrink-0', 'badge-brand' => $ticket->status === \App\Models\SupportTicket::ANSWERED])>{{ \App\Models\SupportTicket::statuses()[$ticket->status] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
