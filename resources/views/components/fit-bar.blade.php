@props(['score', 'label'])

{{-- A score of 1 to 5 as five segments, filled up to the score; the label says it in words. --}}
<span {{ $attributes->class(['inline-flex items-center gap-2']) }}>
    <span class="fit-bar" aria-hidden="true">
        @foreach (range(1, 5) as $step)
            <span @class(['is-on' => $step <= round($score)]) style="--i: {{ $step }}"></span>
        @endforeach
    </span>
    <span>{{ $label }}</span>
</span>
