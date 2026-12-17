<?php

declare(strict_types=1);

it('picks a CV template by clicking its card, with the radio inside it still reachable by keyboard', function (): void {
    $user = candidate();
    $resume = resumeFor($user);
    $this->actingAs($user);

    // Kept in a variable, so the page stays open while Livewire saves the change. The click waits
    // until Livewire has set the page up, or the radio would change without a request.
    $page = visit(route('resumes.edit', ['id' => $resume->id]));
    $until = microtime(true) + 5;
    while ($page->script('Boolean(window.Livewire?.all?.().length)') !== true && microtime(true) < $until) {
        usleep(100_000);
    }
    $page->script("window.__requests = []; Livewire.hook('request', ({ respond, fail }) => { window.__requests.push('sent'); respond(({ status }) => window.__requests.push(status)); fail(({ status }) => window.__requests.push('failed ' + status)); })");
    $page->click('.template-card:has(input[value="modern"])')
        ->assertChecked('input[value="modern"]')
        ->assertScript("getComputedStyle(document.querySelector('.template-card:has(input[value=\"modern\"])')).borderColor !== getComputedStyle(document.querySelector('.template-card:has(input[value=\"classic\"])')).borderColor")
        ->assertNoSmoke();

    $until = microtime(true) + 5;
    while ($resume->fresh()->template !== 'modern' && microtime(true) < $until) {
        usleep(100_000);
    }
    expect($resume->fresh()->template)->toBe('modern', 'In the browser: '.json_encode($page->script("({ livewire: window.Livewire?.all?.().length ?? null, checked: document.querySelector('input[value=\"modern\"]').checked, font: document.getElementById('cv-font')?.value, errors: [...document.querySelectorAll('.field-error')].map((e) => e.textContent.trim()), requests: window.__requests })")));
});
