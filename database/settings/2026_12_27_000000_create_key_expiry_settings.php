<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach ([
            'key_expiry.microsoft_login_expires_on' => null,
            'key_expiry.sharepoint_expires_on' => null,
            'key_expiry.other_keys' => [],
        ] as $property => $default) {
            if (! $this->migrator->exists($property)) {
                $this->migrator->add($property, $default);
            }
        }
    }
};
