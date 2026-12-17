@props(['score', 'size' => 'large'])

@php
    $tone = match (true) {
        $score >= 70 => 'bg-brand-100 text-brand-900 dark:bg-brand-900 dark:text-brand-100',
        $score >= 40 => 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
        default => 'bg-stone-100 text-stone-800 dark:bg-stone-800 dark:text-stone-200',
    };
    $ring = match (true) {
        $score >= 70 => 'text-brand-600 dark:text-brand-400',
        $score >= 40 => 'text-amber-500 dark:text-amber-400',
        default => 'text-stone-400 dark:text-stone-500',
    };
@endphp

@if ($size === 'small')
    <span {{ $attributes->class(['inline-flex size-14 shrink-0 flex-col items-center justify-center rounded-2xl text-lg font-semibold tabular-nums', $tone]) }} aria-label="{{ __('Match: :score %', ['score' => $score]) }}">
        <span aria-hidden="true">{{ $score }}<span class="text-[0.6em]">%</span></span>
    </span>
@else
    {{-- A ring that fills to the score once on load; the circle's length is 100, so the score is the dash. --}}
    <span {{ $attributes->class(['score-ring relative inline-grid size-24 shrink-0 place-items-center font-semibold tabular-nums']) }} aria-label="{{ __('Match: :score %', ['score' => $score]) }}" style="--score: {{ $score }}">
        <svg viewBox="0 0 36 36" class="absolute inset-0 size-full -rotate-90" aria-hidden="true" focusable="false">
            <circle cx="18" cy="18" r="15.9155" pathLength="100" fill="none" stroke-width="3" class="stroke-current text-stone-200 dark:text-stone-800" />
            @if ($score > 0)
                <circle cx="18" cy="18" r="15.9155" pathLength="100" fill="none" stroke-width="3" stroke-linecap="round" class="score-ring-meter stroke-current {{ $ring }}" />
            @endif
        </svg>
        <span class="text-2xl" aria-hidden="true">{{ $score }}<span class="text-[0.6em]">%</span></span>
    </span>
@endif
