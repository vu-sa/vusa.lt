@props(['question'])
<table class="activity-actions" role="presentation" cellspacing="0" cellpadding="0" style="margin:16px 0;max-width:100%;">
<tr>
<td style="@if (! empty($question['secondaryLabel']) && ! empty($question['notMet']))padding-right:8px;@endif vertical-align:top;"><a class="button button-neutral" href="{{ $question['met'] }}">{{ $question['primaryLabel'] }}</a></td>
@if (! empty($question['secondaryLabel']) && ! empty($question['notMet']))
<td style="vertical-align:top;"><a class="button button-neutral" href="{{ $question['notMet'] }}">{{ $question['secondaryLabel'] }}</a></td>
@endif
</tr>
</table>
