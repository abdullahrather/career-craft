@php
    // The workspace and the person name themselves, so Markdown in them stays text.
    $text = fn (string $value): string => addcslashes($value, '\\[]*_`#');
@endphp
<x-mail::message>
# {{ __(':name invited you to :workspace', ['name' => $text($from), 'workspace' => $text($workspace)]) }}

@if ($coach)
{{ __('Join as a coach: you see the workspace\'s candidates and can work in their CVs, letters and applications.') }}
@else
{{ __('If you accept, the workspace\'s coaches can open your CareerCraft account and work in your profile, CVs, letters and applications. Your settings, password and plan stay yours, and you can leave the workspace at any time under Settings.') }}
@endif

<x-mail::button :url="$url">
{{ __('See the invitation') }}
</x-mail::button>

{{ __('The link works for :days days. Sign in, or create an account, with this email address to answer it. If you weren\'t expecting it, ignore this email.', ['days' => $days]) }}
</x-mail::message>
