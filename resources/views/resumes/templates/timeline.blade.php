{{--
    Timeline: dates down the left, each entry a step on a line with a dot.
    The line and dots are backgrounds, not positioned elements, so the text keeps its reading order in the PDF.
--}}
<style>
    .timeline { --rail: 31mm; }
    .timeline header { display: flex; justify-content: space-between; align-items: flex-start; gap: 8mm; padding-bottom: calc(var(--space) * 0.8); border-bottom: 0.8pt solid var(--accent); }
    .timeline h1 { font-size: 2.3em; }
    .timeline .headline { margin-top: 1mm; color: var(--accent); font-size: 1.15em; font-weight: 600; }
    .timeline .contact { margin-top: 2mm; color: #57534e; }
    .timeline .contact span + span::before { content: '·'; margin: 0 2mm; color: #a8a29e; }
    .timeline h2 { margin-bottom: 2.5mm; color: var(--accent); font-size: 1em; letter-spacing: 0.1em; text-transform: uppercase; }
    .timeline .entry { display: grid; grid-template-columns: var(--rail) 1fr; column-gap: 6mm; padding-bottom: calc(var(--space) * 0.6); background:
        radial-gradient(circle, var(--accent) 0 1mm, #fff 1.05mm 1.6mm, transparent 1.65mm) no-repeat calc(var(--rail) + 3mm - 1.6mm) 0.15em / 3.2mm 3.2mm,
        linear-gradient(var(--accent), var(--accent)) no-repeat calc(var(--rail) + 3mm - 0.3pt) 0 / 0.6pt 100%; }
    .timeline .entry + .entry { margin-top: 0; }
    .timeline .entry:last-child { background-size: 3.2mm 3.2mm, 0.6pt 1.2em; }
    .timeline .entry-head { display: contents; }
    /* A non-breaking space after the title: the grid drops the space before the date, and a parser would read "DesignerMar 2021". */
    .timeline .entry-head h3::after { content: '\00a0'; }
    .timeline .entry > *, .timeline .entry-head > * { grid-column: 2; }
    .timeline .entry .when { grid-column: 1; grid-row: 1; white-space: nowrap; text-align: right; font-size: 0.88em; }
    .timeline .where { color: #44403c; }
</style>
<div class="timeline">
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
