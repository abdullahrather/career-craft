<x-layouts.guest :title="__('Updates')">
    <header class="max-w-2xl">
        <h1 class="text-3xl font-semibold sm:text-4xl">{{ __('Updates') }}</h1>
        <p class="muted mt-2">{{ __('What is new in CareerCraft, newest first.') }}</p>
    </header>

    @if ($updates->isEmpty())
        <p class="muted mt-8">{{ __('No updates yet.') }}</p>
    @else
        <ol class="mt-8 flex max-w-3xl flex-col gap-6">
            @foreach ($updates as $update)
                <li class="card">
                    <article aria-labelledby="update-{{ $update->id }}">
                        <time class="muted text-sm" datetime="{{ $update->published_on?->toDateString() }}">{{ $update->published_on?->translatedFormat('j F Y') }}</time>
                        <h2 id="update-{{ $update->id }}" class="mt-1 text-xl font-semibold">{{ $update->title }}</h2>
                        <div class="article mt-3">{!! \App\Support\Content::html($update->body) !!}</div>
                    </article>
                </li>
            @endforeach
        </ol>
        @if ($updates->hasPages())
            <nav class="mt-8 flex max-w-3xl justify-between gap-3" aria-label="{{ __('More updates') }}">
                @if ($updates->previousPageUrl())
                    <a href="{{ $updates->previousPageUrl() }}" class="link">← {{ __('Newer') }}</a>
                @else
                    <span></span>
                @endif
                @if ($updates->nextPageUrl())
                    <a href="{{ $updates->nextPageUrl() }}" class="link">{{ __('Older') }} →</a>
                @endif
            </nav>
        @endif
    @endif
</x-layouts.guest>
