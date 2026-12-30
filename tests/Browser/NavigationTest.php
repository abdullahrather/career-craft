<?php

declare(strict_types=1);

it('opens a page from the command palette with Ctrl K, a few letters and Enter', function (): void {
    $this->actingAs(candidate());

    visit('/dashboard')
        ->keys('[data-palette-open]', 'Control+k')
        ->assertVisible('[data-palette-input]')
        ->typeSlowly('[data-palette-input]', 'applic', 20)
        ->assertAttribute('[role=option][aria-selected=true]', 'data-url', route('applications'))
        ->keys('[data-palette-input]', 'Enter')
        ->assertPathIs('/applications')
        ->assertNoSmoke();
});

it('keeps the sidebar collapsed after a reload, with its link names still there for screen readers', function (): void {
    $this->actingAs(candidate());

    $page = visit('/dashboard')->click('[data-sidebar-collapse]');
    $page->refresh()
        ->assertScript("document.documentElement.classList.contains('sidebar-collapsed')")
        ->assertAttributeMissing('[data-sidebar-collapse]', 'aria-pressed')
        ->assertAttribute('[data-sidebar-collapse]', 'aria-label', 'Expand sidebar')
        ->assertScript("document.querySelector('[data-sidebar] a[href$=\"/jobs\"]').textContent.trim()", __('Jobs'));
});

it('names the page content and the current-page bar for view transitions between pages', function (): void {
    $this->actingAs(candidate());

    visit('/dashboard')->resize(1440, 900)
        ->assertScript("getComputedStyle(document.querySelector('main')).viewTransitionName", 'page')
        ->assertScript("getComputedStyle(document.querySelector('.nav-indicator')).viewTransitionName", 'nav-indicator')
        ->assertScript("document.querySelector('.nav-indicator').closest('a').getAttribute('aria-current')", 'page')
        ->assertNoSmoke();
});

it('turns on the fade between pages in the page itself, before the stylesheet', function (): void {
    // From the stylesheet the rule can reach Chrome too late: no fade, and an error in the console.
    $html = (string) $this->get('/login')->assertOk()->getContent();

    expect($html)->toContain('@view-transition { navigation: auto; }')
        ->and(strpos($html, '@view-transition'))->toBeLessThan(strpos($html, 'rel="stylesheet"'));
});
