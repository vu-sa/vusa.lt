@props(['lang', 'paragraphs', 'closing', 'url', 'action'])
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" lang="{{ $lang }}" style="border-top: 1px solid #e4e4e7; margin: 28px 0 0;">
<tr>
<td style="padding-top: 20px;">
@foreach ($paragraphs as $paragraph)
<p style="color: #52525b; font-size: 14px;">{{ $paragraph }}</p>
@endforeach
<x-mail::button color="neutral" align="left" :url="$url">
{{ $action }}
</x-mail::button>
<p style="color: #52525b; font-size: 14px;">{{ $closing }}</p>
</td>
</tr>
</table>
