<?php

namespace App\Http\Requests;

use App\Support\PushEndpoints;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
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

    private function knownPushService(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! PushEndpoints::allows($value)) {
            $fail('validation.url')->translate();
        }
    }
}
