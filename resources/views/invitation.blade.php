<x-layouts.app :title="__('Invitation')">
    <div class="card mx-auto flex max-w-xl flex-col gap-4">
        @if ($invitation === null)
            <h1 class="text-2xl font-semibold">{{ __('This invitation no longer works') }}</h1>
            <p class="muted">{{ __('It was answered, withdrawn, or ran out. Ask whoever sent it for a new one.') }}</p>
        @else
            <h1 class="text-2xl font-semibold">{{ __('Join :workspace', ['workspace' => $invitation->workspace->name]) }}</h1>
            @if ($invitation->role === \App\Models\Workspace::COACH)
                <p>{{ __('You are invited as a coach: you see the workspace\'s candidates and can work in their CVs, letters and applications.') }}</p>
            @else
                <p>{{ __('You are invited as a candidate. If you accept, the workspace\'s coaches can open your account and work in your profile, CVs, letters and applications.') }}</p>
                <p class="muted text-sm">{{ __('Your settings, password and plan stay yours, and you can leave the workspace at any time under Settings.') }}</p>
            @endif

            @if ($refusal !== null)
                <p class="alert">{{ $refusal }}</p>
            @else
                <div class="flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('invitations.accept', ['token' => $token]) }}">
                        @csrf
                        <button type="submit" class="button button-primary">{{ __('Accept') }}</button>
                    </form>
                    <form method="POST" action="{{ route('invitations.decline', ['token' => $token]) }}">
                        @csrf
                        <button type="submit" class="button">{{ __('Decline') }}</button>
                    </form>
                </div>
            @endif
        @endif
    </div>
</x-layouts.app>
