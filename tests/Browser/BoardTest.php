<?php

declare(strict_types=1);

use App\Models\Application;

it('shows the drop hint in empty columns only', function (): void {
    $user = candidate();
    Application::track($user, ['title' => 'Product Designer']);
    $this->actingAs($user);

    $hint = fn (string $status): string => "getComputedStyle(document.querySelector('[wire\\\\:sort\\\\:group-id=\"{$status}\"]'), '::before').content";

    visit(route('applications'))
        ->assertScript($hint('applied'), '"Drop a card here"')
        ->assertScript($hint('saved'), 'none')
        ->assertNoSmoke();
});
