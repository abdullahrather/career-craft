{{-- Designer: a bold header in the accent colour, projects first, and skills as tags. Single-column, so it reads in order. --}}
{{-- Lighter text uses mixed colours, not opacity: Chrome paints see-through text last, which moves it to the end of the PDF's text. --}}
<style>
    .designer header { display: flex; justify-content: space-between; align-items: center; gap: 8mm; padding: 6mm 7mm; border-radius: 2.5mm; background: var(--accent); color: #fff; }
    .designer h1 { font-size: 2.5em; letter-spacing: -0.015em; }
    .designer .headline { margin-top: 1mm; font-size: 1.2em; color: color-mix(in srgb, var(--accent) 10%, white); }
    .designer .contact { margin-top: 2.5mm; font-size: 0.95em; }
    .designer .contact span + span::before { content: '·'; margin: 0 2mm; color: color-mix(in srgb, var(--accent) 30%, white); }
    .designer .photo { width: 28mm; height: 28mm; border-radius: 50%; border: 0.8mm solid #fff; }
    .designer h2 { display: inline-block; margin-bottom: 2.5mm; padding: 0.6mm 2.5mm; border-radius: 1mm; background: color-mix(in srgb, var(--accent) 12%, white); color: var(--accent); font-size: 0.95em; letter-spacing: 0.06em; text-transform: uppercase; }
    .designer .where { color: #44403c; font-weight: 600; }
    .designer .section-projects .muted a { color: var(--accent); }
</style>
<div class="designer">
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
    @include('resumes.partials.sections', ['skills' => 'tags'])
</div>
