<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\User;
use App\Services\KeyExpiryService;

class KeyExpiringNotification extends BaseNotification
{
    public function __construct(
        private readonly string $keyName,
        private readonly string $expiryDate,
        private readonly int $daysLeft,
        private readonly ?string $keyId = null,
    ) {}

    public function type(): NotificationType
    {
        return NotificationType::KeyExpiring;
    }

    public function title(object $notifiable): string
    {
        $name = KeyExpiryService::displayName($this->keyId ?? '', $this->keyName);

        return $this->daysLeft <= 0
            ? __('notifications.key_expired_title', ['key' => $name])
            : __('notifications.key_expiring_title', ['key' => $name]);
    }

    public function body(object $notifiable): string
    {
        return $this->daysLeft <= 0
            ? __('notifications.key_expired_body', ['date' => $this->expiryDate])
            : __('notifications.key_expiring_body', [
                'date' => __('sistema.key_expiry.days_left', ['date' => $this->expiryDate, 'days' => $this->daysLeft]),
            ]);
    }

    public function url(): string
    {
        return route('settings.keys.edit');
    }

    #[\Override]
    public function primaryAction(): array
    {
        return [
            'label' => __('notifications.action_update_key_date'),
            'url' => $this->url(),
        ];
    }

    #[\Override]
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $notifiable instanceof User
            && ! $notifiable->trashed()
            && $notifiable->is_active
            && $notifiable->isSuperAdmin()
            && parent::shouldSend($notifiable, $channel);
    }
}
