@props(['route', 'label', 'icon'])

{{-- One sidebar link. Collapsed, the sidebar shows only the icon; the name stays for screen readers and shows on hover. --}}
<a href="{{ route($route) }}" class="nav-link shrink-0" title="{{ $label }}" @if (request()->routeIs($route, $route.'.*')) aria-current="page" @endif>
    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
    <span class="sidebar-label">{{ $label }}</span>
</a>
