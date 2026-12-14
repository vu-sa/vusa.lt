<?php

namespace App\Listeners;

use Illuminate\Support\Facades\Log;
use NotificationChannels\WebPush\Events\NotificationFailed;

/**
 * The push service rejects a subscription made under another VAPID key (production keys vs local,
 * or rotated keys) forever. The channel itself only prunes expired ones (404/410), so these piled
 * up as devices that never receive anything.
 */
class PruneRejectedPushSubscription
{
    public function handle(NotificationFailed $event): void
    {
        $response = $event->report->getResponse();

        if ($response === null) {
            return;
        }

        $status = $response->getStatusCode();

        if ($status === 429 || ($status >= 500 && $status < 600)) {
            Log::warning('Transient Web Push delivery failure', [
                'subscription_id' => $event->subscription->getKey(),
                'status' => $status,
            ]);

            return;
        }

        $keyMismatch = $status === 401 || $status === 403
            || ($status === 400 && str_contains((string) $response->getBody(), 'VapidPkHashMismatch'));

        if ($keyMismatch) {
            $event->subscription->delete();
        }
    }
}
