<?php

namespace App\Actions\Notifications;

use Closure;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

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

    /**
     * Deliver to each recipient even when one fails; the first failure is rethrown afterwards
     * so a queued retry resumes only the recipients that were not recorded.
     *
     * @param  iterable<array-key, Closure(): bool>  $deliveries
     */
    public static function each(iterable $deliveries, bool $rethrow = true): int
    {
        $sent = 0;
        $firstFailure = null;

        foreach ($deliveries as $delivery) {
            try {
                $sent += (int) $delivery();
            } catch (Throwable $exception) {
                if ($rethrow && $firstFailure === null) {
                    $firstFailure = $exception;
                } else {
                    report($exception);
                }
            }
        }

        if ($rethrow && $firstFailure !== null) {
            throw $firstFailure;
        }

        return $sent;
    }

    public static function prune(DateTimeInterface $before): int
    {
        return DB::table('notification_deliveries')->where('created_at', '<', $before)->delete();
    }
}
