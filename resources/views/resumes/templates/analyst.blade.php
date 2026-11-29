{{-- Analyst: a clean grid, skills grouped by level, and the figures in results in bold. --}}
<style>
    .analyst header { display: flex; justify-content: space-between; align-items: flex-end; gap: 8mm; padding-bottom: calc(var(--space) * 0.6); border-bottom: 0.8pt solid var(--accent); }
    .analyst h1 { font-size: 2.2em; color: var(--accent); }
    .analyst .headline { margin-top: 1mm; font-size: 1.1em; font-weight: 600; }
    .analyst .contact { text-align: right; color: #57534e; font-size: 0.95em; }
    .analyst h2 { margin-bottom: 2mm; padding: 0.8mm 2mm; background: color-mix(in srgb, var(--accent) 9%, white); color: var(--accent); font-size: 0.92em; letter-spacing: 0.08em; text-transform: uppercase; }
    .analyst .where { color: #44403c; }
    .analyst .entry strong { color: var(--accent); }
    .analyst .level { display: grid; grid-template-columns: 24mm 1fr; gap: 2mm; }
</style>
<div class="analyst">
    <header>
        <div>
            <h1>{{ $doc->name() }}</h1>
            @if ($doc->profile->headline !== '')
                <p class="headline">{{ $doc->profile->headline }}</p>
            @endif
        </div>
        <div class="contact">
            @foreach ($doc->contact() as $item)
                <p>{{ $item }}</p>
            @endforeach
        </div>
        @if ($photo)
            <img class="photo" src="{{ $photo }}" alt="">
        @endif
    </header>
    @include('resumes.partials.sections', ['skills' => 'levels', 'figures' => true])
</div>
