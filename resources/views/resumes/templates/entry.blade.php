{{-- Entry level: education and projects before work experience, with skills as tags. --}}
{{-- No positioned header: PDF readers would put it at the end of the text. --}}
<style>
    .entry-level header { display: flex; justify-content: space-between; align-items: flex-start; gap: 6mm; padding: 5mm 6mm; border-radius: 2mm; background: color-mix(in srgb, var(--accent) 8%, white); }
    .entry-level header .photo { width: 26mm; height: 34mm; }
    .entry-level h1 { font-size: 2.3em; color: var(--accent); }
    .entry-level .headline { margin-top: 1mm; font-size: 1.15em; font-weight: 600; }
    .entry-level .contact { margin-top: 2mm; color: #57534e; }
    .entry-level h2 { margin-bottom: 2mm; padding-bottom: 0.8mm; border-bottom: 0.8pt solid var(--accent); color: var(--accent); font-size: 1.05em; }
    .entry-level .where { color: #44403c; }
</style>
{{-- "entry" is already the class of each job, so the template uses another name. --}}
<div class="entry-level">
    <header>
        <div>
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
    @include('resumes.partials.sections', ['skills' => 'tags'])
</div>
