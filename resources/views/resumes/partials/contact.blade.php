{{--
    Email, phone, place and the profile's links, each in a $tag ('span' or 'p'), with $separator between them if given.
    Links show their short address and open the full one.
--}}
@php
    $tag ??= 'span';
    $separator ??= null;
    $items = [...array_map(fn (string $text): array => ['text' => $text, 'url' => null], $doc->contact()), ...$doc->links()];
@endphp
@foreach ($items as $item)
    <{{ $tag }}>@if ($item['url'] !== null)<a href="{{ $item['url'] }}">{{ $item['text'] }}</a>@else{{ $item['text'] }}@endif</{{ $tag }}>@if ($separator !== null && ! $loop->last){{ $separator }}@endif
@endforeach
