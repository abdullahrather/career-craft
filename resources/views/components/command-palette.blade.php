@props(['links'])

@php
    // Everything the palette can open: the sidebar's pages, then help and updates.
    $items = array_map(fn (array $link): array => ['label' => $link[1], 'url' => route($link[0]), 'icon' => $link[2]], $links);
    $items[] = ['label' => __('Help center'), 'url' => route('help'), 'icon' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01'];
    $items[] = ['label' => __('Updates'), 'url' => route('updates'), 'icon' => 'M4 4h16v12H5.2L4 17.2zM8 9h8M8 13h5'];
@endphp

{{-- Ctrl K (or ⌘ K) opens it anywhere: type to filter, arrows to move, Enter to go. --}}
<dialog data-palette class="palette print:hidden" aria-label="{{ __('Search or jump to…') }}">
    <div class="flex items-center gap-3 border-b border-stone-200 px-4 dark:border-white/10">
        <svg class="size-5 shrink-0 text-stone-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM21 21l-5-5"/></svg>
        <input type="text" data-palette-input class="w-full bg-transparent py-4 text-base outline-hidden placeholder:text-stone-500" placeholder="{{ __('Search or jump to…') }}" role="combobox" aria-expanded="true" aria-controls="palette-list" aria-autocomplete="list" autocomplete="off">
        <kbd>Esc</kbd>
    </div>
    <ul id="palette-list" role="listbox" class="max-h-80 overflow-y-auto p-2" aria-label="{{ __('Jump to') }}">
        @foreach ($items as $index => $item)
            <li role="option" id="palette-{{ $index }}" data-url="{{ $item['url'] }}" data-label="{{ mb_strtolower($item['label']) }}" aria-selected="false" class="palette-item">
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}"/></svg>
                {{ $item['label'] }}
            </li>
        @endforeach
    </ul>
    <p data-palette-empty hidden class="px-5 pb-5 text-sm text-stone-500">{{ __('No matches') }}</p>
</dialog>
