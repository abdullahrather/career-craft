@php
    $user = auth()->user();
    $status = session('status');
    $twoFactorOn = $user->two_factor_confirmed_at !== null;
    $twoFactorPending = $user->two_factor_secret !== null && ! $twoFactorOn;
    $providers = \App\Http\Controllers\SocialLoginController::enabled();
    $connected = $user->socialAccounts->pluck('provider')->all();
@endphp

<x-layouts.app :title="__('Settings')">
    <h1 class="text-3xl font-semibold">{{ __('Settings') }}</h1>

    {{-- Fortify's own status codes are shown next to their sections; anything else is a message. --}}
    @if (is_string($status) && ! in_array($status, ['profile-information-updated', 'password-updated', 'two-factor-authentication-enabled', 'two-factor-authentication-confirmed', 'two-factor-authentication-disabled', 'recovery-codes-generated', 'verification-link-sent'], true))
        <p class="notice mt-6" role="status">{{ $status }}</p>
    @endif
    @if (session('error'))
        <p class="alert mt-6" role="alert">{{ session('error') }}</p>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        {{-- Profile --}}
        <section class="card">
            <h2 class="card-title">{{ __('Profile') }}</h2>
            <form method="POST" action="{{ route('user-profile-information.update') }}" class="mt-4 flex flex-col gap-4">
                @csrf
                @method('PUT')
                <x-field name="name" :label="__('Name')" :value="$user->name" bag="updateProfileInformation" autocomplete="name" required />
                <x-field name="email" type="email" :label="__('Email')" :value="$user->email" bag="updateProfileInformation" autocomplete="email" required />
                <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('A new email address has to be confirmed again.') }}</p>
                @if ($status === 'profile-information-updated')
                    <p class="notice" role="status">{{ __('Saved.') }}</p>
                @endif
                <div><button type="submit" class="button button-primary">{{ __('Save') }}</button></div>
            </form>
        </section>

        {{-- Password --}}
        <section class="card">
            <h2 class="card-title">{{ __('Password') }}</h2>
            @if ($user->password === null)
                <p class="mt-4 text-sm text-zinc-600 dark:text-zinc-400">
                    {{ __('You sign in with Google or GitHub. Set a password to also sign in with your email.') }}
                </p>
                <form method="POST" action="{{ route('password.set') }}" class="mt-4 flex flex-col gap-4">
                    @csrf
                    <x-field name="password" type="password" :label="__('New password (at least 8 characters)')" bag="updatePassword" autocomplete="new-password" required />
                    <x-field name="password_confirmation" type="password" :label="__('Password again')" bag="updatePassword" autocomplete="new-password" required />
                    <div><button type="submit" class="button button-primary">{{ __('Set password') }}</button></div>
                </form>
            @else
                <form method="POST" action="{{ route('user-password.update') }}" class="mt-4 flex flex-col gap-4">
                    @csrf
                    @method('PUT')
                    <x-field name="current_password" type="password" :label="__('Current password')" bag="updatePassword" autocomplete="current-password" required />
                    <x-field name="password" type="password" :label="__('New password (at least 8 characters)')" bag="updatePassword" autocomplete="new-password" required />
                    <x-field name="password_confirmation" type="password" :label="__('Password again')" bag="updatePassword" autocomplete="new-password" required />
                    @if ($status === 'password-updated')
                        <p class="notice" role="status">{{ __('Password changed.') }}</p>
                    @endif
                    <div><button type="submit" class="button button-primary">{{ __('Change password') }}</button></div>
                </form>
            @endif
        </section>

        {{-- Two-factor login --}}
        <section class="card">
            <h2 class="card-title">{{ __('Two-factor login') }}</h2>

            @if ($twoFactorOn)
                <p class="mt-4 text-sm"><span class="badge">{{ __('On') }}</span> {{ __('You need a code from your authenticator app to sign in.') }}</p>

                @if (in_array($status, ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true))
                    <div class="mt-4">
                        <p class="text-sm font-medium">{{ __('Save these recovery codes somewhere safe. Each one works once if you lose your phone.') }}</p>
                        <ul class="mt-2 grid grid-cols-2 gap-1 rounded-lg bg-zinc-100 p-3 font-mono text-sm dark:bg-zinc-800">
                            @foreach ($user->recoveryCodes() as $code)
                                <li>{{ $code }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-4 flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                        @csrf
                        <button type="submit" class="button">{{ __('New recovery codes') }}</button>
                    </form>
                    <form method="POST" action="{{ route('two-factor.disable') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="button button-danger">{{ __('Turn off') }}</button>
                    </form>
                </div>
            @elseif ($twoFactorPending)
                <p class="mt-4 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Scan this with an authenticator app, then enter the code it shows.') }}</p>
                <div class="mt-4 inline-block rounded-lg bg-white p-3" role="img" aria-label="{{ __('QR code for your authenticator app') }}">{!! $user->twoFactorQrCodeSvg() !!}</div>
                <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-4 flex flex-wrap items-end gap-3">
                    @csrf
                    <x-field name="code" :label="__('Code from your app')" bag="confirmTwoFactorAuthentication" inputmode="numeric" autocomplete="one-time-code" required />
                    <button type="submit" class="button button-primary">{{ __('Turn on') }}</button>
                </form>
            @else
                <p class="mt-4 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Protect your account with a code from an authenticator app.') }}</p>
                <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="button button-primary">{{ __('Set up') }}</button>
                </form>
            @endif
        </section>

        {{-- Connected accounts --}}
        @if ($providers !== [])
            <section class="card">
                <h2 class="card-title">{{ __('Connected accounts') }}</h2>
                <ul class="mt-4 flex flex-col gap-3">
                    @foreach ($providers as $provider)
                        @php($label = $provider === 'github' ? 'GitHub' : 'Google')
                        <li class="flex items-center justify-between">
                            <span>{{ $label }}</span>
                            @if (in_array($provider, $connected, true))
                                <form method="POST" action="{{ route('social.disconnect', $provider) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button">{{ __('Disconnect') }}</button>
                                </form>
                            @else
                                <a href="{{ route('social.redirect', $provider) }}" class="button">{{ __('Connect') }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <livewire:settings.reminders />

        <livewire:settings.mail-account />

        <livewire:settings.mailbox />

        @feature(\App\Admin\Flags::EXTENSION)
            <livewire:settings.extension />
        @endfeature

        <livewire:settings.devices />

        <livewire:settings.workspace-membership />

        <livewire:settings.ai-consent />

        @php($usedToday = \App\Models\AiUsage::tokensToday(auth()->user()))
        @php($dailyLimit = \App\Ai\AiSettings::current()->dailyTokens)
        <section class="card">
            <h2 class="card-title">{{ __('AI use today') }}</h2>
            <p class="muted mt-2 text-sm">
                @if ($dailyLimit === 0)
                    {{ __(':used tokens so far. There is no daily limit.', ['used' => number_format($usedToday)]) }}
                @else
                    {{ __(':used of :limit tokens. The allowance starts again at midnight.', ['used' => number_format($usedToday), 'limit' => number_format($dailyLimit)]) }}
                @endif
            </p>
        </section>

        <section id="plan" class="card scroll-mt-6" aria-labelledby="plan-title">
            <h2 id="plan-title" class="card-title">{{ __('Plan') }}</h2>
            @if (! \App\Billing\Plans::enabled())
                <p class="muted mt-2 text-sm">{{ __('This installation has no plan limits.') }}</p>
            @else
                @php($limits = \App\Billing\Plans::limits($user))
                @php($used = \App\Billing\Plans::used($user))
                @php($plan = \App\Billing\Plans::of($user))
                @php($subscription = $user->subscription())
                <p class="mt-2">
                    <span class="badge badge-brand">{{ \App\Billing\Plans::names()[$plan] ?? $plan }}</span>
                    @if ($plan === 'pro' && $subscription?->onGracePeriod())
                        <span class="muted ml-1 text-sm">{{ __('Cancelled: Pro until :date', ['date' => $subscription->ends_at?->translatedFormat('j F Y')]) }}</span>
                    @endif
                </p>
                <dl class="mt-4 flex flex-col gap-2 text-sm">
                    @foreach (['ai_credits' => __('AI credits this month'), 'tailored_cvs' => __('Tailored CVs this month'), 'apply_queue' => __('Jobs in the apply queue')] as $key => $label)
                        <div class="flex flex-wrap justify-between gap-2">
                            <dt>{{ $label }}</dt>
                            <dd class="tabular-nums">{{ $limits[$key] === null ? __(':used, no limit', ['used' => $used[$key]]) : __(':used of :limit', ['used' => $used[$key], 'limit' => $limits[$key]]) }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="muted mt-3 text-sm">{{ __('Every AI request uses one credit. Credits and tailored CVs start again on the 1st of each month.') }}</p>

                @if (\App\Billing\Plans::billing())
                    <div class="mt-4 flex flex-wrap gap-3">
                        @if ($plan !== 'lifetime' && ! \App\Billing\Plans::renewing($user))
                            @if ($plan !== 'pro')
                                <form method="POST" action="{{ route('billing.checkout', 'pro') }}">
                                    @csrf
                                    <button type="submit" class="button button-primary">{{ __('Upgrade to Pro') }}</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('billing.checkout', 'lifetime') }}">
                                @csrf
                                <button type="submit" class="button">{{ __('Buy Lifetime') }}</button>
                            </form>
                        @endif
                        @if ($user->hasStripeId())
                            <a href="{{ route('billing.portal') }}" class="button">{{ __('Billing and invoices') }}</a>
                        @endif
                    </div>
                    @if (\App\Billing\Plans::renewing($user) && $plan !== 'lifetime')
                        <p class="muted mt-2 text-sm">{{ __('To switch to Lifetime, cancel Pro in billing first.') }}</p>
                    @elseif ($plan !== 'lifetime')
                        <p class="muted mt-2 text-sm">{{ __('Pro is paid monthly and can be cancelled at any time; Lifetime is paid once. Stripe handles the payment, adds VAT where it applies and sends the invoice.') }}</p>
                    @endif
                @endif
                @if ($plan !== 'lifetime')
                    <livewire:settings.redeem-code />
                @endif
            @endif
        </section>

        {{-- Your data: a copy of everything, and deleting the account --}}
        <section id="your-data" class="card scroll-mt-6" aria-labelledby="your-data-title">
            <h2 id="your-data-title" class="card-title">{{ __('Your data') }}</h2>
            <p class="muted mt-4 text-sm">{{ __('Download everything CareerCraft keeps about you: your profile, CVs, letters, applications, emails and settings as JSON files, with your photo and documents.') }}</p>
            <div class="mt-4"><a href="{{ route('account.export') }}" class="button">{{ __('Download your data') }}</a></div>
            <p class="muted mt-4 text-sm">{{ __('Emails to and from employers, and the copies of the CV and letter sent with an application, are deleted after :months months. CV and LinkedIn import drafts go after :days days. Your profile, CVs and letters stay until you delete them.', ['months' => \App\Account\Retention::EMAIL_MONTHS, 'days' => \App\Account\Retention::IMPORT_DAYS]) }}</p>

            <h3 class="mt-8 font-semibold">{{ __('Delete your account') }}</h3>
            <p class="muted mt-2 text-sm">{{ __('This deletes your account and everything in it straight away, and can’t be undone. A paid plan ends with it, without a refund. A workspace you run passes to its longest-serving coach, or is deleted if no one else coaches in it.') }}</p>
            <form method="POST" action="{{ route('account.destroy') }}" class="mt-4 flex flex-col gap-4">
                @csrf
                @method('DELETE')
                <x-field name="confirm_email" type="email" :label="__('Type :email to confirm', ['email' => $user->email])" bag="deleteAccount" autocomplete="off" required />
                <div><button type="submit" class="button button-danger">{{ __('Delete my account') }}</button></div>
            </form>
        </section>
    </div>
</x-layouts.app>
