@props(['title' => null])

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
<link rel="icon" href="/favicon.ico" sizes="32x32">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
{{-- What a shared link shows in chats and social networks. --}}
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:title" content="{{ $title ?? config('app.name') }}">
<meta property="og:image" content="{{ asset('social-preview.png') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ __('The CareerCraft logo: your whole job search, from one career profile.') }}">
<meta name="twitter:card" content="summary_large_image">
{{-- Turns on the fade between pages (app.css). In the page itself, because from the stylesheet it can
     reach Chrome too late, which then drops the fade and reports an error. --}}
<style>
    @@view-transition { navigation: auto; }
    @@media (prefers-reduced-motion: reduce) { @@view-transition { navigation: none; } }
</style>
{{-- Before anything paints, so the page never flashes the wrong theme. --}}
<script>
    try {
        const saved = localStorage.getItem('theme');
        if (saved === 'dark' || (!saved && matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
        if (localStorage.getItem('sidebar') === 'collapsed') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    } catch {}
    // The browser skips the fade between pages when the next page can't take part, and reports
    // that as an error nobody handled. The page itself opens as usual.
    for (const change of ['pageswap', 'pagereveal']) {
        addEventListener(change, (event) => event.viewTransition?.ready.catch(() => {}));
    }
</script>
@fonts(['instrument-sans', 'fraunces'])
@vite(['resources/css/app.css', 'resources/js/app.js'])
