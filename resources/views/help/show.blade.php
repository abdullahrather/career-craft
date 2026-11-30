<x-layouts.guest :title="$article->title">
    <a href="{{ route('help') }}" class="link text-sm">← {{ __('Help center') }}</a>

    <article class="mt-4 max-w-3xl">
        <h1 class="text-3xl font-semibold sm:text-4xl">{{ $article->title }}</h1>
        <p class="muted mt-2 text-sm">{{ __('Updated :date', ['date' => $article->updated_at->translatedFormat('j M Y')]) }}</p>
        <div class="article mt-6">{!! \App\Support\Content::html($article->body) !!}</div>
    </article>

    <x-help.ask />
</x-layouts.guest>
