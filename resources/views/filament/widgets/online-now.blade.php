{{-- The panel has no theme of its own, so Tailwind classes outside Filament's CSS don't apply: styles use its variables. --}}
<x-filament-widgets::widget>
    <x-filament::section :heading="__('Online now')">
        @if (! $live)
            <p style="font-size: var(--text-sm); color: var(--gray-500)">{{ __('Live presence is off. It needs the Reverb server: see "Online now" in docs/optional-services.md.') }}</p>
        @else
            {{-- The presence channel gives account numbers as people join and leave; their names come from the server. --}}
            <div
                wire:ignore
                x-data="{
                    ids: [],
                    people: [],
                    connected: false,
                    init() {
                        window.Echo ? this.listen() : window.addEventListener('echo:ready', () => this.listen(), { once: true });
                    },
                    listen() {
                        const channel = window.Echo.join('online');
                        const members = channel.subscription?.members;
                        if (channel.subscription?.subscribed && members) {
                            const ids = [];
                            members.each((member) => ids.push(Number(member.id)));
                            this.update(ids);
                        }
                        channel
                            .here((users) => this.update(users.map((user) => Number(user.id))))
                            .joining((user) => this.update([...this.ids, Number(user.id)]))
                            .leaving((user) => this.update(this.ids.filter((id) => id !== Number(user.id))));
                    },
                    async update(ids) {
                        this.connected = true;
                        this.ids = [...new Set(ids)];
                        this.people = await $wire.names(this.ids);
                    },
                }"
            >
                <p style="font-size: var(--text-3xl); font-weight: var(--font-weight-semibold)" x-text="connected ? ids.length : '–'"></p>
                <p style="margin-top: calc(var(--spacing) * 1); font-size: var(--text-sm); color: var(--gray-500)" x-show="! connected">{{ __('Connecting to the live server…') }}</p>
                <ul style="margin-top: calc(var(--spacing) * 3); display: flex; flex-direction: column; gap: calc(var(--spacing) * 1); font-size: var(--text-sm)" x-show="people.length">
                    <template x-for="person in people" :key="person.id">
                        <li><span style="font-weight: var(--font-weight-medium)" x-text="person.name"></span> <span style="color: var(--gray-500)" x-text="person.email"></span></li>
                    </template>
                </ul>
                <p style="margin-top: calc(var(--spacing) * 2); font-size: var(--text-xs); color: var(--gray-500)" x-show="ids.length > {{ $max }}">{{ __('Only the first :count are listed by name.', ['count' => $max]) }}</p>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
