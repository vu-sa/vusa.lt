@props(['public' => false])
@if($public)
{{ __('mail.public_description') }}

{{ __('mail.open_public_site') }}: {{ config('app.url') }}
@else
{{ __('Mano VU SA') }} – {{ __('mail.platform_description') }}: {{ route('dashboard') }}
@endif

{{ $slot }}
