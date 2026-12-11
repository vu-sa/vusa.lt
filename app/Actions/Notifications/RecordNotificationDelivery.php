<?php

namespace App\Actions\Notifications;

use Closure;
use Illuminate\Support\Facades\DB;

class RecordNotificationDelivery
{
    public static function execute(string $key, Closure $deliver): bool
    {
        return DB::transaction(function () use ($key, $deliver): bool {
            // The unique insert reserves the delivery until dispatch succeeds or rolls back.
            if (DB::table('notification_deliveries')->insertOrIgnore(['delivery_key' => $key]) === 0) {
                return false;
            }

            $deliver();

            return true;
        });
    }
}
