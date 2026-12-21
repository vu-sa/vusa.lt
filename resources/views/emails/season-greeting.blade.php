<x-mail::message>
# {{ $title }}

*{{ $otherLanguageBelow }}*

{{ \App\Support\MailGreeting::forName($recipientName ?? null) }}

@if ($pictureUrl)
<x-mail::picture :src="$pictureUrl" :alt="$pictureAlt" :url="$actionUrl" />
@endif

{{ $story }}

@foreach ($greetings as $greeting)
<x-mail::quote :text="$greeting" />

@endforeach
@if ($otherGreetings)
{{ $otherGreetings }}

@endif
{{ $invitation }}

<x-mail::button color="primary" align="left" :url="$actionUrl">
{{ $actionText }}
</x-mail::button>

{{ $thanks }}

<x-mail::translation :lang="$otherLocale" :paragraphs="$otherLanguage['paragraphs']" :closing="$otherLanguage['thanks']" :action="$otherLanguage['action']" :url="$actionUrl" />

<x-slot:subcopy>
{{ __('notifications.mail.why_received', ['category' => $category]) }} [{{ __('notifications.mail.settings_link') }}]({{ $settingsUrl }})
</x-slot:subcopy>
</x-mail::message>
