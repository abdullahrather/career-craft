<?php

declare(strict_types=1);

$hold = "document.querySelector('[data-hold]').dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, button: 0 }))";

/** The resumes page once Livewire has set it up, so a click reaches its wire:click. */
function readyResumesPage()
{
    $page = visit(route('resumes'));
    // Waits with the page, not usleep: the test's web server runs in this process.
    foreach (range(1, 50) as $attempt) {
        if ($page->script('Boolean(window.Livewire?.all?.().length)') === true) {
            break;
        }
        $page->wait(0.1);
    }

    return $page;
}

it('ignores a quick click on Delete and shows the hint to hold', function (): void {
    $user = candidate();
    resumeFor($user);
    $this->actingAs($user);

    $page = readyResumesPage();
    $page->click('[data-hold]')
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
    $page = readyResumesPage();
    $page->keys('[data-hold]', 'Enter')->wait(1);

    expect($user->resumes()->count())->toBe(1);
});

it('deletes once Delete is held down long enough', function () use ($hold): void {
    $user = candidate();
    resumeFor($user);
    $this->actingAs($user);

    $page = readyResumesPage();
    $page->script($hold);
    $page->wait(2)->assertScript("document.querySelectorAll('[data-hold]').length", 0)->assertNoSmoke();

    expect($user->resumes()->count())->toBe(0);
});
