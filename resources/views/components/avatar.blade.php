@props(['name', 'seed'])

@php
    // Initials, and one of six tints picked by the person's id, so each keeps the same colour.
    $initials = collect(preg_split('/\s+/u', trim($name)) ?: [])->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    $tints = ['avatar-teal', 'avatar-sky', 'avatar-violet', 'avatar-amber', 'avatar-rose', 'avatar-lime'];
@endphp

<span {{ $attributes->class(['avatar', $tints[$seed % count($tints)]]) }} aria-hidden="true">{{ $initials ?: '?' }}</span>
