<?php

declare(strict_types=1);

it('loads the public pages without JavaScript errors or console messages', function (): void {
    visit(['/', '/login', '/register', '/forgot-password', '/help'])->assertNoSmoke();
});

it('gives the browser the built styles and scripts, not the dev server’s', function (): void {
    visit('/login')
        ->assertSourceHas('/build/assets/')
        ->assertSourceMissing('localhost:5173');
});
