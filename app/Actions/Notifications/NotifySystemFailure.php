<?php

namespace App\Actions\Notifications;

use App\Models\User;
use App\Notifications\SystemFailureNotification;

class NotifySystemFailure
{
    /** At most one notice per name, person and day. */
    public static function execute(string $name): int
    {
        $date = today()->toDateString();

        return RecordNotificationDelivery::each(User::query()->superAdmins()->where('is_active', true)->get()
            ->map(fn (User $user) => fn (): bool => RecordNotificationDelivery::execute(
                "system-failure:{$name}:{$date}:{$user->id}",
                fn () => $user->notify(new SystemFailureNotification($name)),
            )), rethrow: false);
    }
}
