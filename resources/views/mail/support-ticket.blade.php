@php
    // People write the subject and the messages, so Markdown in them stays text, not links or formatting.
    $text = fn (string $value): string => addcslashes($value, '\\[]*_`#');
@endphp
<x-mail::message>
# {{ $heading }}

**{{ $text($subject) }}**@if ($from !== null) · {{ __('from :name', ['name' => $text($from)]) }}@endif


@if ($body !== null)
<x-mail::panel>
{{-- Line breaks as written. --}}
{{ str_replace("\n", "  \n", str_replace("\r", '', $text($body))) }}
</x-mail::panel>

@endif
<x-mail::button :url="$url">
{{ $button }}
</x-mail::button>
</x-mail::message>
