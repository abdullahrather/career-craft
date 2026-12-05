<?php

declare(strict_types=1);

use App\Models\Application;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Http;

/** A piece of the spark C's drawing, to find the mark in a page. */
const MARK = '<path d="M46 25.5l1.9 4.6';

/*
 * The logo, the browser and phone icons, and the picture a shared link shows.
 */

it('shows the logo, the spark C and the name, in the header', function (): void {
    $this->get('/')->assertOk()
        ->assertSee(MARK, false)
        ->assertSeeInOrder(['aria-hidden="true"', 'Career<span class="text-amber-600 dark:text-amber-400">Craft</span>'], false);

    $this->actingAs(candidate())->get('/dashboard')->assertOk()->assertSee(MARK, false);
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

it('puts the logo atop every email, with the name as text for when images are blocked', function (): void {
    $html = (string) (new MailMessage)->line('Your interview with Hafenblick Studio is tomorrow.')->render();

    expect($html)->toContain('<img src="'.url('mail-logo.png').'" width="32" height="32" alt=""')
        // In one font: the inliner gives every span the theme's sans font unless it has its own.
        ->toMatch('/serif; font-size: 22px; font-weight: bold; color: #00453f;">Career<span style="[^"]*Georgia, \'Times New Roman\', serif; color: #e17100;">Craft<\/span>/')
        ->not->toContain('laravel.com/img');
    expect(getimagesize(public_path('mail-logo.png')))->toMatchArray([64, 64, 'mime' => 'image/png']);
});

it('prints the logo on the app’s own pages, and never on a candidate’s CV or letter', function (): void {
    $user = candidate();
    $application = Application::track($user, ['title' => 'Product designer', 'company' => 'Hafenblick Studio']);

    // Of the sidebar, only the logo row is printed.
    $this->actingAs($user)->get(route('applications.brief', ['id' => $application->id]))->assertOk()
        ->assertSeeInOrder(['<aside class="print:border-0', '<a href="'.route('home').'"', MARK, '<nav class="print:hidden'], false)
        ->assertDontSee('<aside class="print:hidden', false);

    $letter = readyLetter($user);
    $this->actingAs($user)->get(route('letters.preview', ['id' => $letter->id]))->assertOk()->assertDontSee(MARK, false);

    Http::fake(['gotenberg:3000/*' => Http::response('%PDF-1.7', 200, ['Content-Type' => 'application/pdf'])]);
    $this->actingAs($user)->get('/resumes/'.resumeFor($user)->id.'/preview')->assertOk();
    Http::assertSent(fn (Request $request): bool => ! str_contains((string) collect($request->data())->firstWhere('filename', 'index.html')['contents'], MARK));
});
