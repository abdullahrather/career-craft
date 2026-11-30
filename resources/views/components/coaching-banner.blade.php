{{-- A coach working in a candidate's account sees whose it is, and the way back, on every page. --}}
@if (\App\Workspaces\Coaching::active() && auth()->check())
    <div class="print:hidden flex flex-wrap items-center justify-center gap-x-4 gap-y-1 bg-brand-100 px-4 py-2 text-sm text-brand-950 dark:bg-brand-900 dark:text-brand-50" role="status">
        <p>{{ __('You are working in :name\'s account.', ['name' => auth()->user()?->name]) }}</p>
        <form method="POST" action="{{ route('coaching.back') }}">
            @csrf
            <button type="submit" class="font-semibold underline">{{ __('Back to the workspace') }}</button>
        </form>
    </div>
@endif
