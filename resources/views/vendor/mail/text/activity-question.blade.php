@props(['question'])
@if (! empty($question['campaignLabel']))
[{{ $question['campaignLabel'] }}]
@endif
{{ $question['institution'] }} · {{ $question['since'] }} – {{ $question['until'] }}
@if (! empty($question['meetings']))
{{ __('activity_requests.email_meetings_hint') }}
@foreach ($question['meetings'] as $meeting)
- {{ $meeting['date'] }} · {{ $meeting['label'] }}: {{ $meeting['url'] }}
@endforeach
@endif
<x-mail::activity-actions :question="$question" />
{{ __('notifications.action_not_mine') }}: {{ $question['notMine'] }}
