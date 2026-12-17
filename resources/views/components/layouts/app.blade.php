@props(['title' => null])

@php
    $links = [
        ['dashboard', __('Dashboard'), 'M3 12l9-8 9 8M5 10v10h5v-6h4v6h5V10'],
        ['profile', __('Career profile'), 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0'],
        ['resumes', __('CVs'), 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h6'],
        ['jobs', __('Jobs'), 'M4 8h16v11a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1zM9 8V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3M4 13h16'],
        ['discover', __('Find jobs'), 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM21 21l-5-5'],
        ['apply-queue', __('Apply queue'), 'M4 6h12M4 12h12M4 18h8M18 15l3 3-3 3'],
        ['applications', __('Applications'), 'M4 4h4v16H4zM10 4h4v11h-4zM16 4h4v7h-4z'],
        ['insights', __('Insights'), 'M4 20h16M7 16v-5M12 16V6M17 16v-8'],
        ['portfolio', __('Portfolio'), 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18'],
        ['support', __('Support'), 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM5.6 5.6l3.6 3.6M14.8 14.8l3.6 3.6M18.4 5.6l-3.6 3.6M9.2 14.8l-3.6 3.6'],
        ['settings', __('Settings'), 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 14.1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 10 3.1V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.1a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z'],
    ];
    // Parts of the app switched off for this person leave the sidebar too.
    $flagged = ['discover' => \App\Admin\Flags::DISCOVER, 'apply-queue' => \App\Admin\Flags::APPLY_QUEUE, 'insights' => \App\Admin\Flags::INSIGHTS, 'portfolio' => \App\Admin\Flags::PORTFOLIO];
    $links = array_values(array_filter($links, fn (array $link): bool => ! isset($flagged[$link[0]]) || \Laravel\Pennant\Feature::active($flagged[$link[0]])));
    // A coach in a candidate's account leaves the account's settings alone; a workspace's own members get its page.
    if (\App\Workspaces\Coaching::active()) {
        $links = array_values(array_filter($links, fn (array $link): bool => $link[0] !== 'settings'));
    } elseif (auth()->user() !== null && \App\Workspaces\Coaching::workspaceOf(auth()->user()) !== null) {
        $links[] = ['workspace', __('Workspace'), 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 10h.01M15 10h.01'];
    }
    if (auth()->user()?->can(\App\Admin\Access::SETTINGS)) {
        $links[] = ['admin.ai', __('AI settings'), 'M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9zM19 16l.9 2.1L22 19l-2.1.9L19 22l-.9-2.1L16 19l2.1-.9z'];
    }
    if (auth()->user()?->isStaff()) {
        $links[] = ['filament.admin.pages.dashboard', __('Admin panel'), 'M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z'];
    }

    // The sidebar in groups, in the order of a job search; Support and Settings sit at the bottom.
    $groupOf = [
        'jobs' => __('Job search'), 'discover' => __('Job search'), 'apply-queue' => __('Job search'), 'applications' => __('Job search'),
        'resumes' => __('Documents'), 'portfolio' => __('Documents'),
        'profile' => __('About you'), 'insights' => __('About you'),
        'workspace' => __('Manage'), 'admin.ai' => __('Manage'), 'filament.admin.pages.dashboard' => __('Manage'),
    ];
    $order = ['dashboard', 'jobs', 'discover', 'apply-queue', 'applications', 'resumes', 'portfolio', 'profile', 'insights', 'workspace', 'admin.ai', 'filament.admin.pages.dashboard'];
    $bottom = ['support', 'settings'];
    $groups = [];
    foreach ($order as $route) {
        foreach ($links as $link) {
            if ($link[0] === $route) {
                $groups[$groupOf[$route] ?? ''][] = $link;
            }
        }
    }
    $footerLinks = array_values(array_filter($links, fn (array $link): bool => in_array($link[0], $bottom, true)));
@endphp

{{-- For signed-in people: a sidebar with the whole workflow, which collapses to a top bar on phones. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <x-layouts.head :title="$title" />
</head>
<body class="min-h-screen bg-stone-50 text-stone-900 antialiased dark:bg-stone-950 dark:text-stone-100">
    <x-impersonation-banner />
    <x-coaching-banner />
    {{-- "Online now" in the admin panel, when the app's Reverb server is set up. --}}
    @if (\App\Admin\Presence::joins())
        @vite('resources/js/online.js')
    @endif
    <div class="lg:flex">
        {{-- On paper only the logo row prints, so a printed page (the company brief, the progress report) carries the logo. --}}
        <aside class="print:border-0 print:bg-transparent border-b border-stone-200 bg-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-64 lg:shrink-0 lg:flex-col lg:border-r lg:border-b-0 dark:border-stone-800 dark:bg-stone-900" data-sidebar>
            <div class="brand-row flex items-center justify-between gap-2 px-5 py-4 lg:py-6">
                <x-brand />
                <button type="button" data-sidebar-collapse data-collapse="{{ __('Collapse sidebar') }}" data-expand="{{ __('Expand sidebar') }}" class="collapse-button hidden lg:grid print:hidden" aria-label="{{ __('Collapse sidebar') }}" title="{{ __('Collapse sidebar') }}">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4v16M10 12h10M14 8l-4 4 4 4"/></svg>
                    <span class="sidebar-label sr-only">{{ __('Collapse sidebar') }}</span>
                </button>
                <div class="flex items-center gap-2 lg:hidden print:hidden">
                    <x-theme-toggle />
                </div>
            </div>

            <button type="button" data-palette-open class="palette-trigger mx-3 mb-3 hidden lg:flex print:hidden" aria-label="{{ __('Search or jump to…') }}" title="{{ __('Search or jump to…') }}">
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM21 21l-5-5"/></svg>
                <span class="sidebar-label truncate">{{ __('Search') }}</span>
                <kbd class="sidebar-label ml-auto">Ctrl K</kbd>
            </button>

            <nav class="print:hidden flex gap-1 overflow-x-auto px-3 pb-3 lg:flex-1 lg:flex-col lg:overflow-y-auto lg:pb-3" aria-label="{{ __('Main') }}">
                @foreach ($groups as $heading => $groupLinks)
                    @if ($heading !== '')
                        <p class="nav-heading sidebar-label hidden lg:block">{{ $heading }}</p>
                    @endif
                    @foreach ($groupLinks as [$route, $label, $icon])
                        <x-nav-link :route="$route" :label="$label" :icon="$icon" />
                    @endforeach
                @endforeach
                @if ($footerLinks !== [])
                    <div class="flex gap-1 lg:mt-auto lg:flex-col lg:pt-3">
                        @foreach ($footerLinks as [$route, $label, $icon])
                            <x-nav-link :route="$route" :label="$label" :icon="$icon" />
                        @endforeach
                    </div>
                @endif
            </nav>

            <div class="sidebar-account hidden border-t border-stone-200 p-4 lg:block print:hidden dark:border-stone-800">
                <p class="truncate text-sm font-semibold">{{ auth()->user()?->name }}</p>
                <p class="truncate text-xs text-stone-500 dark:text-stone-400">{{ auth()->user()?->email }}</p>
                <div class="mt-3 flex items-center justify-between gap-2">
                    <x-language-switcher />
                    <x-theme-toggle />
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold text-stone-600 dark:text-stone-400">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="hover:underline">{{ __('Sign out') }}</button>
                    </form>
                    <a href="{{ route('help') }}" class="hover:underline">{{ __('Help center') }}</a>
                    <a href="{{ route('updates') }}" class="hover:underline">{{ __('Updates') }}</a>
                </div>
            </div>

        </aside>

        <main class="page-main mx-auto w-full max-w-5xl flex-1 px-4 py-8 lg:px-10 lg:py-10" wire:transition.navigate="page">
            {{ $slot }}

            <div class="print:hidden mt-10 flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-6 lg:hidden dark:border-stone-800">
                <x-language-switcher />
                <a href="{{ route('help') }}" class="text-sm font-semibold hover:underline">{{ __('Help center') }}</a>
                <a href="{{ route('updates') }}" class="text-sm font-semibold hover:underline">{{ __('Updates') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm font-semibold hover:underline">{{ __('Sign out') }}</button>
                </form>
            </div>
        </main>
    </div>

    <x-command-palette :links="$links" />
</body>
</html>
