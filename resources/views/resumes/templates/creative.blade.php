{{--
    Creative: two columns, with skills, languages and certificates in a coloured sidebar. Contact details and links stay at the top.
    The main column comes first in the page's text, so a reader that ignores columns still gets the work experience before the sidebar.
--}}
@php
    $side = ['skills', 'languages', 'certifications'];
    $main = array_values(array_diff(\App\Models\Resume::SECTIONS, $side));
    // Sections that are hidden or empty leave a column with nothing in it; then the other one takes the full width.
    $shown = array_column($doc->sections(), 'key');
    $hasMain = array_intersect($main, $shown) !== [];
    $hasSide = $photo !== null || array_intersect($side, $shown) !== [];
@endphp
<style>
    .creative header { padding-bottom: calc(var(--space) * 0.8); }
    .creative h1 { font-size: 2.5em; color: var(--accent); letter-spacing: -0.01em; }
    .creative .headline { margin-top: 1mm; font-size: 1.2em; font-weight: 600; }
    .creative .columns { display: grid; grid-template-columns: 1fr 55mm; gap: 7mm; align-items: start; }
    .creative .main > .section:first-child { margin-top: 0; }
    .creative .main h2 { margin-bottom: 2mm; padding-bottom: 0.8mm; border-bottom: 0.8pt solid var(--accent); color: var(--accent); font-size: 1.05em; }
    .creative .where { color: #44403c; }
    .creative aside { padding: 5mm; border-radius: 2mm; background: color-mix(in srgb, var(--accent) 10%, white); font-size: 0.95em; }
    .creative aside h2 { margin-bottom: 1.5mm; color: var(--accent); font-size: 0.9em; letter-spacing: 0.08em; text-transform: uppercase; }
    .creative .contact { margin-top: 2mm; color: #57534e; }
    .creative .contact span + span::before { content: '·'; margin: 0 2mm; color: #a8a29e; }
    .creative aside > .section:first-of-type { margin-top: 0; }
    .creative aside .photo { display: block; width: 100%; height: auto; aspect-ratio: 3 / 4; margin-bottom: 4mm; }
    .creative aside .tag { background: #fff; }
</style>
<div class="creative">
    <header>
        <h1>{{ $doc->name() }}</h1>
        @if ($doc->profile->headline !== '')
            <p class="headline">{{ $doc->profile->headline }}</p>
        @endif
        <p class="contact">@include('resumes.partials.contact')</p>
    </header>
    <div @class(['columns' => $hasMain && $hasSide])>
        @if ($hasMain)
            <div class="main">
                @include('resumes.partials.sections', ['only' => $main])
            </div>
        @endif
        @if ($hasSide)
            <aside>
                @if ($photo)
                    <img class="photo" src="{{ $photo }}" alt="">
                @endif
                @include('resumes.partials.sections', ['only' => $side, 'skills' => 'tags'])
            </aside>
        @endif
    </div>
</div>
