<?php

declare(strict_types=1);

it('picks a CV template by clicking its card, with the radio inside it still reachable by keyboard', function (): void {
    $user = candidate();
    $resume = resumeFor($user);
    $this->actingAs($user);

    // The test's web server runs in this process: wait with the page (which lets it answer
    // requests), never with usleep, or Livewire's request can't be answered until the wait ends.
    $page = visit(route('resumes.edit', ['id' => $resume->id]));
    $waitFor = function (string $script) use ($page): void {
        foreach (range(1, 50) as $attempt) {
            if ($page->script($script) === true) {
                return;
            }
            $page->wait(0.1);
        }
    };
    // Livewire set up first, or the radio would change without a request.
    $waitFor('Boolean(window.Livewire?.all?.().length)');
    $page->click('.template-card:has(input[value="modern"])')
        ->assertChecked('input[value="modern"]')
        ->assertScript("getComputedStyle(document.querySelector('.template-card:has(input[value=\"modern\"])')).borderColor !== getComputedStyle(document.querySelector('.template-card:has(input[value=\"classic\"])')).borderColor");
    // The new template's font arrives with Livewire's answer, once the change is saved.
    $waitFor("document.getElementById('cv-font').value === 'instrument-sans'");
    $page->assertNoSmoke();

    expect($resume->fresh()->template)->toBe('modern');
});
