{{-- Developer: the tech stack as tags near the top, then projects with their links. --}}
<style>
    .developer header { display: flex; justify-content: space-between; align-items: flex-start; gap: 8mm; padding-bottom: calc(var(--space) * 0.8); border-bottom: 1.2mm solid var(--accent); }
    .developer h1 { font-size: 2.3em; letter-spacing: -0.01em; }
    .developer .headline { margin-top: 1mm; color: var(--accent); font-size: 1.15em; font-weight: 600; }
    .developer .contact { margin-top: 2mm; color: #57534e; }
    .developer .contact span + span::before { content: '/'; margin: 0 2mm; color: #a8a29e; }
    .developer h2 { display: flex; align-items: center; gap: 2.5mm; margin-bottom: 2mm; color: var(--accent); font-size: 0.92em; letter-spacing: 0.1em; text-transform: uppercase; }
    .developer h2::after { content: ''; flex: 1; border-top: 0.4pt solid #d6d3d1; }
    .developer .where { font-weight: 600; color: #44403c; }
    .developer .section-projects .muted a { color: var(--accent); }
</style>
<div class="developer">
    <header>
        <div>
            <h1>{{ $doc->name() }}</h1>
            @if ($doc->profile->headline !== '')
                <p class="headline">{{ $doc->profile->headline }}</p>
            @endif
            <p class="contact">
                @foreach ($doc->contact() as $item)
                    <span>{{ $item }}</span>
                @endforeach
            </p>
        </div>
        @if ($photo)
            <img class="photo" src="{{ $photo }}" alt="">
        @endif
    </header>
    @include('resumes.partials.sections', ['skills' => 'tags'])
</div>
