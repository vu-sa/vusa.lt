@props(['question'])
{{ $question['primaryLabel'] }}: {{ $question['met'] }}
@if (! empty($question['secondaryLabel']) && ! empty($question['notMet']))

{{ $question['secondaryLabel'] }}: {{ $question['notMet'] }}
@endif
