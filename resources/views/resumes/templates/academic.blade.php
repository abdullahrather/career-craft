{{-- Academic: plain and formal, education first. --}}
{{-- No small capitals: PDF readers turn synthesised ones into garbled text. No positioned header either, as that moves it to the end of the text. --}}
<style>
    .academic header { display: flex; justify-content: space-between; align-items: flex-start; gap: 8mm; padding-bottom: calc(var(--space) * 0.7); border-bottom: 0.4pt solid #1c1917; }
    .academic h1 { font-size: 2.1em; font-weight: 600; }
    .academic .headline { margin-top: 1mm; font-size: 1.1em; font-style: italic; }
    .academic .contact { margin-top: 1.5mm; color: #57534e; }
    .academic h2 { margin-bottom: 2mm; color: var(--accent); font-size: 1.1em; letter-spacing: 0.02em; }
    .academic .where { font-style: italic; }
</style>
<div class="academic">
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
    @include('resumes.partials.sections')
</div>
