<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\User;

/** Names the task only: its output can hold people's addresses, so it stays on the status page. */
class SystemFailureNotification extends BaseNotification
{
    public function __construct(private readonly string $taskName) {}

    public function type(): NotificationType
    {
        return NotificationType::SystemFailure;
    }

    public function title(object $notifiable): string
    {
        return __('notifications.system_failure_title', ['task' => $this->taskName]);
    }

    public function body(object $notifiable): string
    {
        return __('notifications.system_failure_body');
    }

    public function url(): string
    {
        return route('systemStatus');
    }

    #[\Override]
    public function primaryAction(): array
    {
        return [
            'label' => __('notifications.action_open_system_status'),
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
