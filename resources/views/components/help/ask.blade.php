{{-- Below the help center: where to go when the articles don't answer it. --}}
<aside class="card mt-10 max-w-3xl">
    <h2 class="font-semibold">{{ __('Still stuck?') }}</h2>
    @auth
        <p class="muted mt-1 text-sm">{{ __('Ask the team, and you get the answer by email.') }}</p>
        <a href="{{ route('support') }}" class="button mt-4">{{ __('Ask the team') }}</a>
    @else
        <p class="muted mt-1 text-sm">{{ __('Sign in to ask the team, and you get the answer by email.') }}</p>
        <a href="{{ route('login') }}" class="button mt-4">{{ __('Sign in') }}</a>
    @endauth
</aside>
