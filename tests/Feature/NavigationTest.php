<?php

declare(strict_types=1);

use App\Admin\Flags;
use Laravel\Pennant\Feature;

/*
 * The sidebar in groups, with Support and Settings at the bottom, and the command palette that
 * lists the same pages.
 */

it('groups the sidebar in the order of a job search, with Support and Settings last', function (): void {
    $this->actingAs(candidate())->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder([
            __('Dashboard'),
            __('Job search'), __('Jobs'), __('Find jobs'), __('Apply queue'), __('Applications'),
            __('Documents'), __('CVs'), __('Portfolio'),
            __('About you'), __('Career profile'), __('Insights'),
            __('Support'), __('Settings'),
        ]);
});

it('lists every sidebar page in the command palette, plus help and updates', function (): void {
    $response = $this->actingAs(candidate())->get(route('dashboard'))->assertOk();

    $palette = str($response->getContent())->after('data-palette')->before('</dialog>')->toString();
    foreach (['dashboard', 'jobs', 'discover', 'apply-queue', 'applications', 'resumes', 'portfolio', 'profile', 'insights', 'support', 'settings', 'help', 'updates'] as $route) {
        expect($palette)->toContain('data-url="'.route($route).'"');
    }
});

it('leaves a page that is switched off out of the palette too', function (): void {
    $user = candidate();
    Feature::for($user)->deactivate(Flags::INSIGHTS);

    $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $palette = str($response->getContent())->after('data-palette')->before('</dialog>')->toString();
    expect($palette)->not->toContain('data-url="'.route('insights').'"')
        ->and($palette)->toContain('data-url="'.route('jobs').'"');
});

it('marks the page you are on with one bar, inside its link, for the bar to slide between pages', function (): void {
    $html = $this->actingAs(candidate())->get(route('jobs'))->assertOk()->getContent();

    expect(substr_count($html, 'class="nav-indicator"'))->toBe(1)
        ->and(preg_match('/<a href="'.preg_quote(route('jobs'), '/').'"[^>]*aria-current="page"\s*>(.*?)<\/a>/s', $html, $link))->toBe(1)
        ->and($link[1])->toContain('<span class="nav-indicator" aria-hidden="true"></span>')
        ->and($html)
        ->toContain('class="page-main mx-auto w-full max-w-5xl flex-1 px-4 py-8 lg:px-10 lg:py-10" wire:transition.navigate="page"');
});
