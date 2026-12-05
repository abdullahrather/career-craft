<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

it('takes a person from signing up to an offer', function (): void {
    Notification::fake();
    $password = 'hafenblick-2026'; // A made-up test password. gitleaks:allow

    $page = visit('/register')
        ->fill('name', 'Lena Brandt')
        ->fill('email', 'lena@example.com')
        ->fill('password', $password)
        ->fill('password_confirmation', $password)
        ->click('main form[action$="/register"] button[type=submit]')
        ->assertPathIs('/email/verify');

    // The link from the confirmation email.
    $lena = User::query()->where('email', 'lena@example.com')->sole();
    $page->navigate(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $lena->id, 'hash' => sha1($lena->email)]))
        ->assertPathIs('/dashboard')
        ->assertSee('Lena');

    // A CV to send.
    $page->navigate('/resumes')
        ->fill('#name', 'Product design roles')
        ->press('Make this CV')
        ->assertPathBeginsWith('/resumes/')
        ->assertSee('Product design roles');

    // A job found elsewhere, taken through to an offer.
    $page->navigate('/applications')
        ->click('Add a job found elsewhere')
        ->fill('#title', 'Senior product designer')
        ->fill('#company', 'Nordwind Mobility')
        ->press('Add to Saved')
        ->assertSeeIn('#column-saved', 'Saved (1)')
        ->assertSee('Nordwind Mobility')
        ->select('select[aria-label="Status of Senior product designer"]', 'applied')
        ->assertSeeIn('#column-applied', 'Applied (1)')
        ->select('select[aria-label="Status of Senior product designer"]', 'interviewing')
        ->assertSeeIn('#column-interviewing', 'Interviewing (1)')
        ->select('select[aria-label="Status of Senior product designer"]', 'offer')
        ->assertSeeIn('#column-offer', 'Offer (1)')
        ->assertNoJavaScriptErrors();

    expect($lena->applications()->sole())
        ->status->toBe('offer')
        ->applied_on->not->toBeNull();
});
