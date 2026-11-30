{{-- An admin signed in as this person to help them sees whose account this is, and the way back, on every page they can reach. --}}
@if (session()->has(\App\Http\Controllers\ImpersonationController::SESSION_KEY) && auth()->check())
    <div class="print:hidden flex flex-wrap items-center justify-center gap-x-4 gap-y-1 bg-amber-100 px-4 py-2 text-sm text-amber-950 dark:bg-amber-900 dark:text-amber-50" role="status">
        <p>{{ __('You are signed in as :name (:email) to help them.', ['name' => auth()->user()?->name, 'email' => auth()->user()?->email]) }}</p>
        <form method="POST" action="{{ route('impersonation.stop') }}">
            @csrf
            <button type="submit" class="font-semibold underline">{{ __('Back to my account') }}</button>
        </form>
    </div>
@endif
