<?php

declare(strict_types=1);

use App\Models\Application;

it('counts the stat row up to the real numbers', function (): void {
    $user = candidate();
    foreach (range(1, 3) as $i) {
        Application::track($user, ['title' => "Role {$i}"])->moveTo('applied');
    }
    $this->actingAs($user);

    visit('/dashboard')
        ->wait(1)
        ->assertScript("[...document.querySelectorAll('[data-count-up]')].map((e) => e.textContent).join()", '3,0,0,0')
        ->assertNoSmoke();
});
