<section id="workspace-settings" class="card flex flex-col gap-3" aria-labelledby="workspace-settings-title">
    <h2 id="workspace-settings-title" class="card-title">{{ __('Workspace') }}</h2>
    @if ($looksAfter !== null)
        <p class="text-sm">{{ __(':workspace looks after your account. Its coaches can open it and work in your profile, CVs, letters and applications, but not in these settings.', ['workspace' => $looksAfter->name]) }}</p>
        @if ($coaches !== [])
            <p class="muted text-sm">{{ __('Coaches: :names', ['names' => implode(', ', $coaches)]) }}</p>
        @endif
        <button type="button" wire:click="leave" wire:confirm="{{ __('Leave :workspace? Its coaches can no longer open your account.', ['workspace' => $looksAfter->name]) }}" class="button self-start">{{ __('Leave the workspace') }}</button>
    @elseif ($runs !== null)
        <p class="muted text-sm">{{ __('You coach in :workspace.', ['workspace' => $runs->name]) }}</p>
        <a href="{{ route('workspace') }}" class="button self-start">{{ __('Open the workspace') }}</a>
    @else
        <p class="muted text-sm">{{ __('Coaching others? A workspace keeps the people you help in one place, and you work in each one\'s CVs, letters and applications.') }}</p>
        <a href="{{ route('workspace') }}" class="button self-start">{{ __('Open the workspace') }}</a>
    @endif
</section>
