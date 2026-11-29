{{-- Executive: a large name, the profile in a box, work experience next, and generous room around the header. --}}
<style>
    .executive header { display: flex; justify-content: space-between; align-items: flex-end; gap: 8mm; padding-bottom: calc(var(--space) * 1.2); border-bottom: 1.6pt solid var(--accent); }
    .executive h1 { font-size: 2.9em; letter-spacing: 0.01em; color: var(--accent); }
    .executive .headline { margin-top: 1.5mm; font-size: 1.25em; letter-spacing: 0.04em; text-transform: uppercase; color: #44403c; }
    .executive .contact { margin-top: 2.5mm; color: #57534e; }
    .executive .contact span + span::before { content: '·'; margin: 0 2mm; color: #a8a29e; }
    .executive .section { margin-top: calc(var(--space) * 1.25); }
    .executive .section-summary { padding: 4mm 5mm; border-left: 1.2mm solid var(--accent); background: color-mix(in srgb, var(--accent) 6%, white); }
    .executive .summary { font-size: 1.08em; }
    .executive h2 { margin-bottom: 2.5mm; color: var(--accent); font-size: 1em; letter-spacing: 0.14em; text-transform: uppercase; }
    .executive .where { font-weight: 600; color: #44403c; }
</style>
<div class="executive">
    <header>
        <div>
            <h1>{{ $doc->name() }}</h1>
            @if ($doc->profile->headline !== '')
                <p class="headline">{{ $doc->profile->headline }}</p>
            @endif
            <p class="contact">@include('resumes.partials.contact')</p>
        </div>
        @if ($photo)
            <img class="photo" src="{{ $photo }}" alt="">
        @endif
    </header>
    @include('resumes.partials.sections')
</div>
