<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class FacebookUrl implements ValidationRule
{
    private const array DOMAINS = ['facebook.com', 'fb.com', 'fb.me', 'fb.watch'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $url = is_string($value) ? parse_url($value) : false;
        $host = strtolower($url['host'] ?? '');

        $isFacebook = in_array(strtolower($url['scheme'] ?? ''), ['http', 'https'], true)
            && ! isset($url['user'])
            && array_any(self::DOMAINS, fn (string $domain): bool => $host === $domain || str_ends_with($host, ".{$domain}"));

        if (! $isFacebook) {
            $fail(__('validation.facebook_url'));
        }
    }
}
