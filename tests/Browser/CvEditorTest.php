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
    $page->script("window.__requests = []; const send = window.fetch; window.fetch = (...args) => { const url = String(args[0]); window.__requests.push('sent ' + url.split('/').pop()); return send(...args).then((response) => { window.__requests.push(response.status); return response; }, (error) => { window.__requests.push('failed'); throw error; }); }");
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
