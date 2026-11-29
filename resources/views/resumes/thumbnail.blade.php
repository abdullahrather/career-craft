{{-- A small sketch of a template's layout for the picker, in its default colour. Decorative: the name and description say the rest. --}}
@php
    $accent = \App\Models\Resume::TEMPLATES[$key]['accent'];
    $grey = '#d6d3d1';
    // Lines of body text: [x, y, width].
    $lines = fn (int $x, int $y, int $count, int $width = 36): array => array_map(fn (int $i): array => [$x, $y + $i * 4, $i % 3 === 2 ? (int) ($width * 0.7) : $width], range(0, $count - 1));
@endphp
<svg viewBox="0 0 48 64" width="48" height="64" aria-hidden="true" focusable="false" class="shrink-0 rounded-sm border border-stone-300 bg-white dark:border-stone-600">
    @switch($key)
        @case('classic')
            <rect x="14" y="5" width="20" height="3" fill="{{ $accent }}"/>
            <rect x="10" y="10" width="28" height="1.5" fill="{{ $grey }}"/>
            <rect x="6" y="14" width="36" height="0.6" fill="{{ $accent }}"/>
            @foreach ($lines(6, 19, 10) as [$x, $y, $w])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="1.5" fill="{{ $grey }}"/>@endforeach
            @break
        @case('modern')
            <rect x="6" y="5" width="22" height="3.5" fill="{{ $accent }}"/>
            <rect x="6" y="10" width="16" height="1.5" fill="{{ $grey }}"/>
            @foreach ([17, 37] as $y)<rect x="6" y="{{ $y }}" width="1.2" height="3" fill="{{ $accent }}"/>@endforeach
            @foreach ($lines(9, 18, 11, 33) as [$x, $y, $w])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="1.5" fill="{{ $grey }}"/>@endforeach
            @break
        @case('compact')
            <rect x="6" y="5" width="18" height="3" fill="#44403c"/>
            <rect x="30" y="5" width="12" height="1.2" fill="{{ $grey }}"/><rect x="30" y="7.5" width="12" height="1.2" fill="{{ $grey }}"/>
            <rect x="6" y="10" width="36" height="0.8" fill="{{ $accent }}"/>
            @foreach ($lines(6, 13, 13) as [$x, $y, $w])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="1.3" fill="{{ $grey }}"/>@endforeach
            @break
        @case('timeline')
            <rect x="6" y="5" width="20" height="3" fill="#44403c"/>
            <rect x="6" y="10" width="14" height="1.5" fill="{{ $accent }}"/>
            <rect x="17.7" y="17" width="0.6" height="40" fill="{{ $accent }}"/>
            @foreach ([17, 31, 45] as $y)
                <rect x="6" y="{{ $y }}" width="9" height="1.5" fill="{{ $grey }}"/>
                <circle cx="18" cy="{{ $y + 0.8 }}" r="1.4" fill="{{ $accent }}"/>
                @foreach ($lines(22, $y, 3, 20) as [$x, $ly, $w])<rect x="{{ $x }}" y="{{ $ly }}" width="{{ $w }}" height="1.5" fill="{{ $grey }}"/>@endforeach
            @endforeach
            @break
        @case('developer')
            <rect x="6" y="5" width="20" height="3" fill="#44403c"/>
            <rect x="6" y="10" width="14" height="1.5" fill="{{ $accent }}"/>
            <rect x="6" y="14" width="36" height="1.2" fill="{{ $accent }}"/>
            @foreach ([6, 14, 23, 31] as $x)<rect x="{{ $x }}" y="19" width="7" height="3" rx="0.6" fill="none" stroke="{{ $accent }}" stroke-width="0.5"/>@endforeach
            @foreach ($lines(6, 26, 9) as [$x, $y, $w])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="1.5" fill="{{ $grey }}"/>@endforeach
            @break
        @case('analyst')
            <rect x="6" y="5" width="20" height="3.5" fill="{{ $accent }}"/>
            <rect x="30" y="5" width="12" height="1.2" fill="{{ $grey }}"/><rect x="30" y="7.5" width="12" height="1.2" fill="{{ $grey }}"/>
            @foreach ([14, 34] as $y)<rect x="6" y="{{ $y }}" width="36" height="3" fill="{{ $accent }}" fill-opacity="0.15"/>@endforeach
            @foreach ($lines(6, 19, 3) as [$x, $y, $w])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="1.5" fill="{{ $grey }}"/>@endforeach
            @foreach ($lines(6, 39, 5) as [$x, $y, $w])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="1.5" fill="{{ $grey }}"/>@endforeach
            @break
        @case('academic')
            <rect x="6" y="5" width="22" height="3" fill="#1c1917"/>
            <rect x="6" y="10" width="16" height="1.5" fill="{{ $grey }}"/>
            <rect x="6" y="14" width="36" height="0.4" fill="#1c1917"/>
            @foreach ($lines(6, 19, 10) as [$x, $y, $w])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="1.5" fill="{{ $grey }}"/>@endforeach
            @break
        @case('designer')
            <rect x="4" y="4" width="40" height="13" rx="1.5" fill="{{ $accent }}"/>
            <rect x="8" y="7.5" width="18" height="3" fill="#fff"/>
            <rect x="8" y="12" width="12" height="1.2" fill="#fff" fill-opacity="0.8"/>
            <circle cx="37" cy="10.5" r="4" fill="#fff" fill-opacity="0.85"/>
            <rect x="6" y="21" width="12" height="3" rx="0.6" fill="{{ $accent }}" fill-opacity="0.15"/>
            @foreach ($lines(6, 27, 8) as [$x, $y, $w])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="1.5" fill="{{ $grey }}"/>@endforeach
            @break
        @case('creative')
            <rect x="5" y="5" width="22" height="3.5" fill="{{ $accent }}"/>
            <rect x="5" y="10" width="14" height="1.5" fill="{{ $grey }}"/>
            <rect x="31" y="15" width="13" height="44" rx="1" fill="{{ $accent }}" fill-opacity="0.15"/>
            @foreach ($lines(33, 18, 9, 9) as [$x, $y, $w])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="1.3" fill="{{ $accent }}" fill-opacity="0.5"/>@endforeach
            @foreach ($lines(5, 16, 11, 23) as [$x, $y, $w])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="1.5" fill="{{ $grey }}"/>@endforeach
            @break
        @case('entry')
            <rect x="4" y="4" width="40" height="11" rx="1.5" fill="{{ $accent }}" fill-opacity="0.12"/>
            <rect x="7" y="7" width="20" height="3" fill="{{ $accent }}"/>
            <rect x="7" y="11.5" width="14" height="1.2" fill="{{ $grey }}"/>
            @foreach ($lines(6, 19, 10) as [$x, $y, $w])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="1.5" fill="{{ $grey }}"/>@endforeach
            @break
        @case('executive')
            <rect x="6" y="5" width="26" height="4" fill="{{ $accent }}"/>
            <rect x="6" y="11" width="18" height="1.3" fill="{{ $grey }}"/>
            <rect x="6" y="15" width="36" height="0.9" fill="{{ $accent }}"/>
            <rect x="6" y="19" width="36" height="9" fill="{{ $accent }}" fill-opacity="0.08"/>
            <rect x="6" y="19" width="1.2" height="9" fill="{{ $accent }}"/>
            @foreach ($lines(6, 33, 7) as [$x, $y, $w])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="1.5" fill="{{ $grey }}"/>@endforeach
            @break
        @default
            {{-- The Lebenslauf: a title, a photo, and dates on the left of each row. --}}
            <rect x="6" y="5" width="12" height="1.2" fill="{{ $accent }}"/>
            <rect x="6" y="8" width="20" height="3" fill="#44403c"/>
            <rect x="34" y="5" width="8" height="10" rx="0.6" fill="{{ $grey }}"/>
            <rect x="6" y="18" width="36" height="0.6" fill="{{ $accent }}"/>
            @foreach (range(0, 8) as $i)
                <rect x="6" y="{{ 22 + $i * 4 }}" width="8" height="1.5" fill="{{ $grey }}"/>
                <rect x="17" y="{{ 22 + $i * 4 }}" width="{{ $i % 3 === 2 ? 17 : 25 }}" height="1.5" fill="{{ $grey }}"/>
            @endforeach
    @endswitch
</svg>
