@props(['metadata'])
<link rel="canonical" href="{{ $metadata['url'] }}">
@foreach ($metadata as $property => $value)
    @if ($value !== null)<meta property="og:{{ $property }}" content="{{ $value }}">@endif
@endforeach
