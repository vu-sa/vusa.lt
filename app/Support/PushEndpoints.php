<?php

namespace App\Support;

use Illuminate\Support\Str;

final class PushEndpoints
{
    /** The server posts to these addresses, so only a browser vendor's push service will do. */
    public static function allows(string $endpoint): bool
    {
        $parts = parse_url($endpoint);

        return is_array($parts) && ($parts['scheme'] ?? '') === 'https' && ! isset($parts['port']) && ! isset($parts['user'])
            && Str::is(config('webpush.endpoint_hosts'), strtolower($parts['host'] ?? ''));
    }
}
