<?php

declare(strict_types=1);

$hold = "document.querySelector('[data-hold]').dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, button: 0 }))";

it('ignores a quick click on Delete and shows the hint to hold', function (): void {
    $user = candidate();
    resumeFor($user);
    $this->actingAs($user);

    visit(route('resumes'))
        ->click('[data-hold]')
        ->assertScript("document.querySelector('[data-hold]').classList.contains('hold-hint')")
        ->wait(1)
        ->assertNoSmoke();

    expect($user->resumes()->count())->toBe(1);
});

it('asks in a dialog from the keyboard, and keeps the CV when the dialog is dismissed', function (): void {
    $user = candidate();
    resumeFor($user);
    $this->actingAs($user);

    // The browser dismisses the dialog, as pressing Cancel would.
    visit(route('resumes'))->keys('[data-hold]', 'Enter')->wait(1);

    expect($user->resumes()->count())->toBe(1);
});

it('deletes once Delete is held down long enough', function () use ($hold): void {
    $user = candidate();
    resumeFor($user);
    $this->actingAs($user);

    $page = visit(route('resumes'));
    $page->script($hold);
    $page->wait(2)->assertScript("document.querySelectorAll('[data-hold]').length", 0)->assertNoSmoke();

    expect($user->resumes()->count())->toBe(0);
});
