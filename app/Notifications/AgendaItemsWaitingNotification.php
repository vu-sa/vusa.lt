<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\Institution;

class AgendaItemsWaitingNotification extends BaseNotification
{
    private readonly string $receiverId;

    /** @var array<string, string> */
    private readonly array $receiverNames;

    /** @var array<string, string> */
    private readonly array $originNames;

    public function __construct(Institution $receiver, Institution $origin, private readonly int $count, private readonly ?string $agendaItemId = null)
    {
        $this->receiverId = $receiver->id;
        $this->receiverNames = $receiver->getTranslations('name');
        $this->originNames = $origin->getTranslations('name');
    }

    public function type(): NotificationType
    {
        return NotificationType::AgendaItemsWaiting;
    }

    public function title(object $notifiable): string
    {
        return __('notifications.agenda_items_waiting_title', [
            'institution' => self::localName($this->originNames),
            'items' => $this->itemCount(),
        ]);
    }

    /** @param array<string, string> $names */
    private static function localName(array $names): string
    {
        return $names[app()->getLocale()] ?? $names['lt'] ?? $names['en'] ?? '';
    }

    private function itemCount(): string
    {
        $form = app()->getLocale() === 'lt' ? $this->lithuanianCountForm() : ($this->count === 1 ? 'one' : 'many');

        return __("notifications.agenda_items_waiting_count.{$form}", ['count' => $this->count]);
    }

    private function lithuanianCountForm(): string
    {
        $lastDigit = $this->count % 10;
        $lastTwoDigits = $this->count % 100;

        return match (true) {
            $lastDigit === 0, $lastTwoDigits >= 11 && $lastTwoDigits <= 19 => 'many',
            $lastDigit === 1 => 'one',
            default => 'few',
        };
    }

    public function body(object $notifiable): string
    {
        return __('notifications.agenda_items_waiting_body', ['receiver' => self::localName($this->receiverNames)]);
    }

    public function url(): string
    {
        // Notices queued before this field existed come back without it.
        $itemId = $this->agendaItemId ?? null;

        return $itemId === null
            ? route('institutions.show', $this->receiverId)
            : route('institutions.pendingAgendaItems.show', ['institution' => $this->receiverId, 'agendaItem' => $itemId]);
    }

    #[\Override]
    public function primaryAction(): array
    {
        return ['label' => __('notifications.agenda_items_waiting_action'), 'url' => $this->url()];
    }
}
