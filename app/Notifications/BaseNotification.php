<?php

namespace App\Notifications;

use App\Enums\EmailDelivery;
use App\Enums\NotificationCategory;
use App\Enums\NotificationType;
use App\Enums\NotificationUrgency;
use App\Models\Duty;
use App\Models\User;
use App\Support\QuietHours;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * One content contract (title, body, primaryAction, context) rendered in-app, by email and as push.
 * Subclasses declare their NotificationType; category, urgency and channel defaults follow from it,
 * and the recipient's per-type preferences decide delivery in via().
 */
abstract class BaseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $skipDigest = false;

    abstract public function type(): NotificationType;

    public function category(): NotificationCategory
    {
        return $this->type()->section();
    }

    public function urgency(): NotificationUrgency
    {
        return $this->type()->urgency();
    }

    /**
     * Get the notification title.
     */
    abstract public function title(object $notifiable): string;

    /**
     * Get the notification body.
     */
    abstract public function body(object $notifiable): string;

    public function excerpt(object $notifiable): ?string
    {
        return null;
    }

    /**
     * Get the URL to navigate to.
     */
    abstract public function url(): string;

    /**
     * Get the emoji/icon for the notification.
     */
    public function icon(): string
    {
        return match ($this->category()) {
            NotificationCategory::Comment => '💬',
            NotificationCategory::Task => '☑️',
            NotificationCategory::Reservation => '📅',
            NotificationCategory::Meeting => '🗓️',
            NotificationCategory::Registration => '📝',
            NotificationCategory::User => '👤',
            NotificationCategory::Duty => '🎯',
            NotificationCategory::System => '🔔',
        };
    }

    /**
     * Get the ModelEnum key for the related model (for icon display on frontend).
     * Return null to use the category's default icon.
     */
    public function modelClass(): ?string
    {
        return null;
    }

    /**
     * The one action this notification asks for; null when it only reports something.
     *
     * @return array{label: string, url: string}|null
     */
    public function primaryAction(): ?array
    {
        return null;
    }

    /**
     * A second action, only when the answer is binary.
     *
     * @return array{label: string, url: string}|null
     */
    public function secondaryAction(): ?array
    {
        return null;
    }

    /**
     * Label/value rows saying what this is about (institution, date, deadline); keep to four.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public function context(object $notifiable): array
    {
        return [];
    }

    /**
     * Turn `notifications.context.*` key => value pairs into context() rows, dropping blank values
     * so an absent relation never renders an empty row.
     *
     * @param  array<string, string|int|null>  $rows
     * @return array<int, array{label: string, value: string}>
     */
    protected function contextRows(array $rows): array
    {
        $context = [];

        foreach ($rows as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $context[] = ['label' => __('notifications.context.'.$key), 'value' => (string) $value];
        }

        return $context;
    }

    /**
     * @deprecated Superseded by primaryAction()/secondaryAction(); remove once stored notification
     *             rows written before them have aged out. Kept so those rows keep their shape.
     *
     * @return array<int, array{label: string, url: string}>
     */
    public function actions(): array
    {
        return array_values(array_filter([$this->primaryAction(), $this->secondaryAction()]));
    }

    /**
     * Get the subject (actor) information.
     *
     * @return array{modelClass: string, name: string, image?: string}|null
     */
    public function subject(): ?array
    {
        return null;
    }

    /**
     * Get the object (target) information.
     *
     * @return array{modelClass: string, name: string, url: string, id?: string|int}|null
     */
    public function object(): ?array
    {
        return null;
    }

    /**
     * Push is held until 07:00 during quiet hours; in-app and email are never delayed.
     */
    public function withDelay(object $notifiable, string $channel): ?CarbonInterface
    {
        if ($channel === WebPushChannel::class && QuietHours::isQuiet(now())) {
            return QuietHours::nextEnd(now());
        }

        return null;
    }

    /**
     * In-app always, so the bell is the full record even while muted; email and push follow the
     * recipient's choice for this type. Locked role-inbox mail is sent regardless.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database', 'broadcast'];

        if (! $notifiable instanceof User) {
            return $channels;
        }

        if ($this->allowsExternalDelivery($notifiable, WebPushChannel::class)) {
            $channels[] = WebPushChannel::class;
        }

        if ($this->allowsExternalDelivery($notifiable, 'mail')) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (in_array($channel, ['database', 'broadcast'], true)) {
            return true;
        }

        return match (true) {
            $notifiable instanceof User => $this->allowsExternalDelivery($notifiable, $channel),
            $notifiable instanceof Duty => ! $notifiable->trashed() && ($notifiable->is_active ?? true),
            default => true,
        };
    }

    private function allowsExternalDelivery(User $user, string $channel): bool
    {
        if ($user->trashed() || ! ($user->is_active ?? true)) {
            return false;
        }

        $type = $this->type();

        if ($channel === 'mail' && $type->lockedEmail() === EmailDelivery::Immediate) {
            return true;
        }

        if ($channel === WebPushChannel::class && $type === NotificationType::TestPush) {
            return true;
        }

        if ($user->isGloballyMuted()) {
            return false;
        }

        return match ($channel) {
            'mail' => $user->emailDeliveryFor($type) === EmailDelivery::Immediate,
            WebPushChannel::class => $user->wantsPushFor($type),
            default => true,
        };
    }

    /**
     * Get the array representation of the notification (for database storage).
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => $this->category()->value,
            'type' => $this->type()->value,
            'modelClass' => $this->modelClass() ?? $this->category()->modelEnumKey(),
            'title' => $this->title($notifiable),
            'body' => $this->body($notifiable),
            'excerpt' => $this->excerpt($notifiable),
            'url' => $this->url(),
            'icon' => $this->icon(),
            'color' => $this->category()->color(),
            'primaryAction' => $this->primaryAction(),
            'secondaryAction' => $this->secondaryAction(),
            'context' => $this->context($notifiable),
            'actions' => $this->actions(),
            'subject' => $this->subject(),
            'object' => $this->object(),
        ];
    }

    /**
     * Get the broadcast representation of the notification.
     */
    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }

    /**
     * Get the mail representation of the notification: the same contract the in-app list renders.
     */
    public function toMail(object $notifiable): MailMessage|Mailable
    {
        $action = $this->primaryAction() ?? ['label' => __('common.view'), 'url' => $this->url()];

        return (new MailMessage)
            ->subject(Str::limit($this->title($notifiable), 59, '…'))
            ->action($action['label'], $action['url'])
            ->markdown('emails.notification', [
                'recipientName' => $notifiable->name ?? null,
                'title' => $this->title($notifiable),
                'body' => $this->body($notifiable),
                'excerpt' => $this->excerpt($notifiable),
                'context' => $this->context($notifiable),
                'secondaryAction' => $this->secondaryAction(),
                'category' => __($this->category()->labelKey()),
                'settingsUrl' => route('profile.notifications'),
            ]);
    }

    /**
     * Get the Web Push representation of the notification: one line, one action, one deep link.
     */
    public function toWebPush(object $notifiable, $notification): WebPushMessage
    {
        $action = $this->primaryAction() ?? ['label' => __('common.view'), 'url' => $this->url()];

        $body = $this->body($notifiable);
        $excerpt = $this->excerpt($notifiable);

        $quoteLength = mb_strlen(__('notifications.quote', ['text' => '']));
        $bodyLimit = $excerpt === null ? 120 : 120 - mb_strlen(' — ') - $quoteLength - 2;

        if (mb_strlen($body) > $bodyLimit) {
            $body = mb_substr($body, 0, $bodyLimit - 1).'…';
        }

        if ($excerpt !== null) {
            $excerptLimit = 120 - mb_strlen($body.' — ') - $quoteLength;
            if (mb_strlen($excerpt) > $excerptLimit) {
                $excerpt = mb_substr($excerpt, 0, $excerptLimit - 1).'…';
            }

            $body .= ' — '.__('notifications.quote', ['text' => $excerpt]);
        }

        // Channels queue separately, so clamp to 1 if WebPush runs before the database write commits.
        $unreadCount = method_exists($notifiable, 'unreadNotifications')
            ? max(1, $notifiable->unreadNotifications()->count())
            : 1;

        return (new WebPushMessage)
            ->title($this->title($notifiable))
            ->icon('/images/icons/favicons/favicon-196x196.png')
            ->body($body)
            ->action($action['label'], 'view')
            // Android defers normal-urgency pushes while the phone idles (Doze); an ask should not wait.
            ->options($this->urgency() === NotificationUrgency::Act
                ? ['TTL' => 86400, 'urgency' => 'high']
                : ['TTL' => 3600, 'urgency' => 'normal'])
            ->data(['url' => $action['url'], 'unreadCount' => $unreadCount]);
    }

    public function digestLine(object $notifiable): string
    {
        return Str::limit($this->body($notifiable), 200);
    }

    public function digestGroupTitle(object $notifiable): string
    {
        return $this->title($notifiable);
    }

    public function toDigestItem(object $notifiable): array
    {
        return [
            'category' => $this->category()->value,
            'type' => $this->type()->value,
            'digestLine' => $this->digestLine($notifiable),
            'digestGroupTitle' => $this->digestGroupTitle($notifiable),
            'title' => $this->title($notifiable),
            'body' => Str::limit($this->body($notifiable), 200),
            'excerpt' => $this->excerpt($notifiable),
            'url' => $this->url(),
            'icon' => $this->icon(),
            'context' => $this->context($notifiable),
            'primaryAction' => $this->primaryAction(),
            'object' => $this->object(),
        ];
    }
}
