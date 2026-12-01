@props(['question'])
@if (! empty($question['campaignLabel']))
<p style="font-size:12px;font-weight:600;letter-spacing:0.06em;text-transform:uppercase;color:#52525b;margin:16px 0 4px;">{{ $question['campaignLabel'] }}</p>
@endif
<p><strong>{{ $question['institution'] }}</strong> · {{ $question['since'] }} – {{ $question['until'] }}</p>
@if (! empty($question['meetings']))
<p style="font-size:13px;color:#52525b;margin:8px 0 4px;">{{ __('activity_requests.email_meetings_hint') }}</p>
@foreach ($question['meetings'] as $meeting)
<p style="margin:4px 0;"><a href="{{ $meeting['url'] }}">{{ $meeting['date'] }} · {{ $meeting['label'] }}</a></p>
@endforeach
@endif
<x-mail::activity-actions :question="$question" />
<p><a href="{{ $question['notMine'] }}">{{ __('notifications.action_not_mine') }}</a></p>
