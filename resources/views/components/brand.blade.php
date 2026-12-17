{{-- The logo: the spark C and the name; a workspace's own logo for its coaches and candidates. --}}
@php($brand = auth()->user() !== null ? \App\Models\Workspace::brandFor(auth()->user()) : null)
@if ($brand !== null)
    <a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'inline-flex items-center']) }}>
        <img src="{{ route('workspace.logo', ['v' => md5((string) $brand->logo_path)]) }}" alt="{{ $brand->name }}" class="brand-logo max-h-10 max-w-44">
    </a>
@else
    <a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 font-display text-xl font-semibold tracking-tight text-brand-800 dark:text-brand-200']) }}>
        <x-logo-mark class="size-8 shrink-0" />
        <span class="brand-name">Career<span class="text-amber-600 dark:text-amber-400">Craft</span></span>
    </a>
@endif
