@props(['lang', 'paragraphs', 'closing', 'url', 'action'])
---

@foreach ($paragraphs as $paragraph)
{{ $paragraph }}

@endforeach
{{ $action }}: {{ $url }}

{{ $closing }}
