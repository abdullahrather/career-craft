<x-layouts.guest :title="__('Help center')">
    <header class="max-w-2xl">
        <h1 class="text-3xl font-semibold sm:text-4xl">{{ __('Help center') }}</h1>
        <p class="muted mt-2">{{ __('How CareerCraft works, step by step.') }}</p>
    </header>

    @if ($articles->isEmpty())
        <p class="muted mt-8">{{ __('No articles yet.') }}</p>
    @else
        <ul class="mt-8 grid gap-4 sm:grid-cols-2">
            @foreach ($articles as $article)
                <li>
                    <a href="{{ route('help.show', ['slug' => $article->slug]) }}" class="card block h-full hover:border-brand-400 dark:hover:border-brand-600">
                        <h2 class="font-semibold">{{ $article->title }}</h2>
                        <p class="muted mt-2 line-clamp-2 text-sm">{{ \Illuminate\Support\Str::limit(strip_tags(\App\Support\Content::html($article->body)), 160) }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    <x-help.ask />
</x-layouts.guest>
