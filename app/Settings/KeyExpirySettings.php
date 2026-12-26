<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class KeyExpirySettings extends Settings
{
    public ?string $microsoft_login_expires_on = null;

    public ?string $sharepoint_expires_on = null;

    /** @phpstan-var list<array{id: string, name: string, expires_on: string}> The settings package cannot parse a shape in a plain `var` tag. */
    public array $other_keys = [];

    public static function group(): string
    {
        return 'key_expiry';
    }
}
