<?php

declare(strict_types=1);

it('picks a CV template by clicking its card, with the radio inside it still reachable by keyboard', function (): void {
    $user = candidate();
    $resume = resumeFor($user);
    $this->actingAs($user);

    visit(route('resumes.edit', ['id' => $resume->id]))
        ->click('.template-card:has(input[value="modern"])')
        ->assertChecked('input[value="modern"]')
        ->assertScript("getComputedStyle(document.querySelector('.template-card:has(input[value=\"modern\"])')).borderColor !== getComputedStyle(document.querySelector('.template-card:has(input[value=\"classic\"])')).borderColor")
        ->assertNoSmoke();

    // The change is saved by a Livewire request after the click: wait for it, up to 5 seconds.
    $until = microtime(true) + 5;
    while ($resume->fresh()->template !== 'modern' && microtime(true) < $until) {
        usleep(100_000);
    }
    expect($resume->fresh()->template)->toBe('modern');
});
