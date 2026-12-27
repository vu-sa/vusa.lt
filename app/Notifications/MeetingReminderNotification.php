<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\Meeting;
use App\Notifications\Concerns\DescribesMeeting;
use App\Notifications\Concerns\NamesObjectInTitle;
use App\Support\QuietHours;
use Carbon\CarbonInterval;
use NotificationChannels\WebPush\WebPushChannel;

/**
 * Notification sent to remind users about upcoming meetings.
 */
class MeetingReminderNotification extends BaseNotification
{
    use DescribesMeeting;
    use NamesObjectInTitle;

    public function type(): NotificationType
    {
        return NotificationType::MeetingReminder;
    }

    public function __construct(protected Meeting $meeting, protected int $hoursUntil, protected ?int $minutesUntil = null) {}

    #[\Override]
    public function via(object $notifiable): array
    {
        $channels = parent::via($notifiable);
        $now = now();

        if (QuietHours::isQuiet($now) && QuietHours::nextEnd($now)->gte($this->meeting->start_time)) {
            return array_values(array_diff($channels, [WebPushChannel::class]));
        }

        return $channels;
    }

    public function title(object $notifiable): string
    {
        if ($this->hoursUntil <= 2) {
            return __('notifications.meeting_reminder_soon_title', ['meeting' => $this->object()['name']]);
        }

        return __('notifications.meeting_reminder_title', ['meeting' => $this->object()['name']]);
    }

    public function body(object $notifiable): string
    {
        if (isset($this->minutesUntil) && $this->minutesUntil !== $this->hoursUntil * 60) {
            $duration = CarbonInterval::minutes($this->minutesUntil)->cascade()
                ->locale(app()->getLocale())->forHumans(short: app()->isLocale('lt'));

            return __('notifications.meeting_reminder_body_duration', [
                'meeting' => $this->meetingPhrase($this->meeting),
                'duration' => rtrim($duration, '.'),
            ]);
        }

        if ($this->hoursUntil <= 1) {
            return __('notifications.meeting_reminder_body_one_hour', ['meeting' => $this->meetingPhrase($this->meeting)]);
        }

        return __('notifications.meeting_reminder_body', [
            'meeting' => $this->meetingPhrase($this->meeting),
            'hours' => $this->hoursUntil,
        ]);
    }

    public function url(): string
    {
        return route('meetings.show', $this->meeting->id);
    }

    #[\Override]
    public function icon(): string
    {
        return $this->hoursUntil <= 2 ? '⏰' : '🗓️';
    }

    public function modelClass(): ?string
    {
        return 'MEETING';
    }

    public function object(): ?array
    {
        return [
            'modelClass' => 'Meeting',
            'name' => $this->meeting->institutions->first()->name ?? __('Susitikimas'),
            'url' => $this->url(),
            'id' => $this->meeting->id,
        ];
    }

    #[\Override]
    public function context(object $notifiable): array
    {
        $type = $this->meeting->type;

        return $this->contextRows([
            'date' => $this->meeting->start_time->format($type?->isDateOnly() ? 'Y-m-d' : 'Y-m-d H:i'),
            'format' => $type?->label(app()->getLocale()),
        ]);
    }

    #[\Override]
    public function primaryAction(): ?array
    {
        return [
            'label' => __('notifications.action_view_meeting'),
            'url' => $this->url(),
        ];
    }
}
