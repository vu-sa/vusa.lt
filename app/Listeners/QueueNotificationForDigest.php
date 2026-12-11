<?php

namespace App\Listeners;

use App\Enums\EmailDelivery;
use App\Models\NotificationDigestQueue;
use App\Models\User;
use App\Notifications\BaseNotification;
use Illuminate\Notifications\Events\NotificationSending;

/**
 * Listener to queue notifications for email digest.
 *
 * Queues a notification for the email digest when the recipient chose "Suvestinėje" for its type.
 */
class QueueNotificationForDigest
{
    /**
     * Handle the event.
     */
    public function handle(NotificationSending $event): void
    {
        if (config('app.env') === 'staging') {
            return;
        }

        // Only queue once per notification — NotificationSending fires for each channel,
        // so we use the 'database' channel as the canonical trigger
        if ($event->channel !== 'database') {
            return;
        }

        $notification = $event->notification;
        $notifiable = $event->notifiable;

        // Only process BaseNotification instances
        if (! $notification instanceof BaseNotification || $notification->skipDigest) {
            return;
        }

        // Only process for User notifiables
        if (! $notifiable instanceof User) {
            return;
        }

        if ($notifiable->trashed() || ! ($notifiable->is_active ?? true) || $notifiable->isGloballyMuted()
            || $notifiable->emailDeliveryFor($notification->type()) !== EmailDelivery::Digest
            || $notifiable->notificationEmails() === []) {
            return;
        }

        $item = new NotificationDigestQueue([
            'user_id' => $notifiable->id,
            'notification_id' => $notification->id,
            'notification_class' => $notification::class,
            'category' => $notification->category()->value,
            'data' => $notification->toDigestItem($notifiable),
        ]);
        $item->updateTimestamps();

        NotificationDigestQueue::query()->insertOrIgnore($item->getAttributes());
    }
}
