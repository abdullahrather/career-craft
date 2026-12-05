<?php

declare(strict_types=1);

/*
 * The logo, the browser and phone icons, and the picture a shared link shows.
 */

it('shows the logo, the spark C and the name, in the header', function (): void {
    $this->get('/')->assertOk()
        ->assertSee('<path d="M46 25.5l1.9 4.6', false)
        ->assertSeeInOrder(['aria-hidden="true"', 'Career<span class="text-amber-600 dark:text-amber-400">Craft</span>'], false);

    $this->actingAs(candidate())->get('/dashboard')->assertOk()->assertSee('<path d="M46 25.5l1.9 4.6', false);
});

it('gives every page the icons and a preview for shared links', function (): void {
    foreach (['/', '/login'] as $page) {
        $this->get($page)->assertOk()
            ->assertSee('<link rel="icon" href="/favicon.ico" sizes="32x32">', false)
            ->assertSee('<link rel="icon" href="/favicon.svg" type="image/svg+xml">', false)
            ->assertSee('<link rel="apple-touch-icon" href="/apple-touch-icon.png">', false)
            // Chats and social networks need the full address of the picture.
            ->assertSee('<meta property="og:image" content="'.url('social-preview.png').'">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
    }

    $this->get('/login')->assertSee('<meta property="og:title" content="'.__('Sign in').'">', false);
});

it('ships the icons and the preview at the sizes browsers, phones and networks expect', function (): void {
    expect(getimagesize(public_path('apple-touch-icon.png')))->toMatchArray([180, 180, 'mime' => 'image/png'])
        ->and(getimagesize(public_path('social-preview.png')))->toMatchArray([1200, 630, 'mime' => 'image/png'])
        ->and((string) file_get_contents(public_path('favicon.svg')))->toStartWith('<svg viewBox="0 0 64 64"');

    // An icon file holding 16, 32 and 48 pixel PNGs.
    $ico = (string) file_get_contents(public_path('favicon.ico'));
    $sizes = [];
    foreach (range(0, unpack('v', $ico, 4)[1] - 1) as $i) {
        $entry = unpack('Cwidth/Cheight/x6/Vlength/Voffset', $ico, 6 + 16 * $i);
        expect(substr($ico, $entry['offset'], 8))->toBe("\x89PNG\r\n\x1a\n");
        $sizes[] = $entry['width'];
    }
    expect(substr($ico, 0, 4))->toBe("\0\0\1\0")->and($sizes)->toBe([16, 32, 48]);
});
