<?php

namespace App\Listeners;

use App\Models\User;
use App\Settings\DocumentDiscoverySettings;
use Illuminate\Support\Facades\Auth;
use Spatie\LaravelSettings\Events\SavingSettings;

/** Listens before the save: afterwards the previous values are gone. */
class LogSettingsChange
{
    /** The scan's own checkpoint, whose delta link carries an access token. */
    private const array SKIPPED = [DocumentDiscoverySettings::class];

    public function handle(SavingSettings $event): void
    {
        $user = Auth::user();

        if (! $user instanceof User || in_array($event->settings::class, self::SKIPPED, true)) {
            return;
        }

        $previous = $event->originalValues;
        $changed = $event->properties->filter(
            fn (mixed $value, string $key): bool => $previous === null || $value != $previous->get($key),
        );

        if ($changed->isEmpty()) {
            return;
        }

        activity()
            ->causedBy($user)
            ->event('settings_updated')
            ->withProperties([
                'group' => $event->settings::group(),
                'attributes' => $changed->all(),
                'old' => $previous?->only($changed->keys())->all() ?? [],
            ])
            ->log('settings_updated');
    }
}
