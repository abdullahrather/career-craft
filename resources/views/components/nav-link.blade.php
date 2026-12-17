@props(['route', 'label', 'icon'])

{{-- One sidebar link. Collapsed, the sidebar shows only the icon; the name stays for screen readers and shows on hover. --}}
@php($current = request()->routeIs($route, $route.'.*'))
<a href="{{ route($route) }}" class="nav-link shrink-0" title="{{ $label }}" @if ($current) aria-current="page" @endif>
    {{-- The bar marking the page you are on: one element, so it slides to the next page's link. --}}
    @if ($current)
        <span class="nav-indicator" aria-hidden="true"></span>
    @endif
    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
    <span class="sidebar-label">{{ $label }}</span>
</a>
