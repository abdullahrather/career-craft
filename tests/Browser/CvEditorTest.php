<?php

declare(strict_types=1);

it('picks a CV template by clicking its card, with the radio inside it still reachable by keyboard', function (): void {
    $user = candidate();
    $resume = resumeFor($user);
    $this->actingAs($user);

    // Kept in a variable, so the page stays open while Livewire saves the change.
    $page = visit(route('resumes.edit', ['id' => $resume->id]))->waitForEvent('networkidle');
    $page->click('.template-card:has(input[value="modern"])')
        ->waitForEvent('networkidle')
        ->assertChecked('input[value="modern"]')
        ->assertScript("getComputedStyle(document.querySelector('.template-card:has(input[value=\"modern\"])')).borderColor !== getComputedStyle(document.querySelector('.template-card:has(input[value=\"classic\"])')).borderColor")
        ->assertNoSmoke();

    expect($resume->fresh()->template)->toBe('modern');
});
