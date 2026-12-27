<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\PushSubscription;

/**
 * Self-scoped: the subscription is always written against the acting user.
 */
class StorePushSubscriptionRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'url:https', 'max:'.PushSubscription::ENDPOINT_MAX_LENGTH, $this->knownPushService(...)],
            'keys.auth' => 'required|string',
            'keys.p256dh' => 'required|string',
            'contentEncoding' => 'nullable|string',
            'deviceName' => 'nullable|string|max:255',
        ];
    }

    /** The server posts to this address, so it may only be a browser vendor's push service. */
    private function knownPushService(string $attribute, mixed $value, Closure $fail): void
    {
        $parts = is_string($value) ? parse_url($value) : false;

        if (! is_array($parts) || isset($parts['port']) || isset($parts['user'])
            || ! Str::is(config('webpush.endpoint_hosts'), strtolower($parts['host'] ?? ''))) {
            $fail('validation.url')->translate();
        }
    }
}
