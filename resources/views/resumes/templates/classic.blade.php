{{-- Classic: a centred header and ruled section headings. Calm and traditional. --}}
{{-- No positioned header or photo: PDF readers put positioned content at the end of the text, after the last section. A grid keeps the photo beside the centred name instead. --}}
<style>
    .classic header { text-align: center; padding-bottom: var(--space); border-bottom: 0.8pt solid var(--accent); }
    .classic header.has-photo { display: grid; grid-template-columns: 34mm 1fr 34mm; align-items: start; min-height: 40mm; }
    .classic header.has-photo .who { grid-column: 2; }
    .classic header .photo { grid-column: 3; justify-self: end; }
    .classic h1 { font-size: 2.3em; color: var(--accent); letter-spacing: 0.01em; }
    .classic .headline { margin-top: 1.2mm; font-size: 1.15em; }
    .classic .contact { margin-top: 1.5mm; color: #57534e; }
    .classic h2 { margin-bottom: 2mm; padding-bottom: 0.8mm; border-bottom: 0.4pt solid #d6d3d1; color: var(--accent); font-size: 0.92em; letter-spacing: 0.12em; text-transform: uppercase; }
</style>
<div class="classic">
    <header @class(['has-photo' => $photo])>
        <div class="who">
            <h1>{{ $doc->name() }}</h1>
            @if ($doc->profile->headline !== '')
                <p class="headline">{{ $doc->profile->headline }}</p>
            @endif
            <p class="contact">@include('resumes.partials.contact', ['separator' => ' · '])</p>
        </div>
        @if ($photo)
            <img class="photo" src="{{ $photo }}" alt="">
        @endif
    </header>
    @include('resumes.partials.sections')
</div>
