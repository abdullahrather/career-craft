<?php

declare(strict_types=1);

use App\Applications\EmailSender;
use App\Applications\MailServers;
use App\Livewire\Applications\Email;
use App\Livewire\Settings\MailAccount as MailAccountSettings;
use App\Livewire\Settings\Mailbox as MailboxSettings;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

it('stops guessing at the account forms after ten tries a minute, per form and address', function (): void {
    for ($i = 0; $i < 10; $i++) {
        $this->post('/forgot-password', ['email' => "someone{$i}@example.com"])->assertStatus(302);
    }

    $this->post('/forgot-password', ['email' => 'someone@example.com'])->assertTooManyRequests();
    $this->post('/register', ['name' => 'Lena', 'email' => 'lena@example.com', 'password' => 'x'])->assertStatus(302);
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.20'])->post('/forgot-password', ['email' => 'someone@example.com'])->assertStatus(302);
});

it('stops password guessing on the confirm-password form', function (): void {
    $user = User::factory()->create(['password' => Hash::make('the-password')]);

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($user)->post('/user/confirm-password', ['password' => "guess-{$i}"]);
    }

    $this->actingAs($user)->post('/user/confirm-password', ['password' => 'the-password'])->assertTooManyRequests();
});

it('limits every page and Livewire request to 300 a minute per person', function (): void {
    $user = User::factory()->create();
    $other = User::factory()->create();

    for ($i = 0; $i < 300; $i++) {
        $this->actingAs($user)->post('/locale', ['locale' => 'en']);
    }

    $this->actingAs($user)->get('/dashboard')->assertTooManyRequests();
    $this->actingAs($other)->get('/dashboard')->assertOk();
});

it('sends at most thirty emails to employers an hour', function (): void {
    $server = fakeMailServer();
    $user = candidate();
    mailAccountFor($user);
    $application = recordedApplication($user);
    for ($i = 0; $i < EmailSender::PER_HOUR; $i++) {
        RateLimiter::hit("employer-emails:{$user->id}", 3600);
    }

    Livewire::actingAs($user)->test(Email::class, ['applicationId' => $application->id])
        ->set('emailTo', 'jobs@nordwind.example')->set('emailSubject', 'Bewerbung')->set('emailBody', 'Guten Tag')
        ->call('send')
        ->assertHasErrors('send')
        ->assertSee('You sent many messages in a short time. Try again in 60 minutes.');
    expect($server->sent())->toBe([]);
});

it('tests a typed-in mail server only a few times an hour, for sending and reading together', function (): void {
    $server = fakeMailServer();
    $user = User::factory()->create();
    for ($i = 0; $i < MailServers::TESTS_PER_HOUR; $i++) {
        RateLimiter::hit("mail-server-tests:{$user->id}", 3600);
    }

    Livewire::actingAs($user)->test(MailAccountSettings::class)
        ->set('mailHost', 'smtp.mailbox.example')->set('mailPort', 587)->set('mailSecurity', 'starttls')
        ->set('mailUsername', 'lena@mailbox.example')->set('mailPassword', 'app-password')
        ->set('mailFrom', 'lena@mailbox.example')->set('mailName', 'Lena Brandt')
        ->call('save')
        ->assertHasErrors(['test' => 'Checked a moment ago. Try again in 60 minutes.']);
    $inbox = fakeInbox();
    Livewire::actingAs($user)->test(MailboxSettings::class)
        ->set('boxHost', 'imap.mailbox.example')->set('boxPort', 993)->set('boxSecurity', 'ssl')
        ->set('boxUsername', 'lena@mailbox.example')->set('boxPassword', 'app-password')
        ->call('save')
        ->assertHasErrors(['boxTest' => 'Checked a moment ago. Try again in 60 minutes.']);

    expect($server->settings)->toBe([])->and($user->mailAccount()->exists())->toBeFalse()->and($user->mailbox()->exists())->toBeFalse();
});
