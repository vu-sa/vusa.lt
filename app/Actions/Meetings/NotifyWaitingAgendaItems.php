<?php

namespace App\Actions\Meetings;

use App\Actions\Notifications\RecordNotificationDelivery;
use App\Models\AgendaItemHandoff;
use App\Models\Institution;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use App\Notifications\AgendaItemsWaitingNotification;
use App\Services\Meetings\PendingAgendaItems;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

final readonly class NotifyWaitingAgendaItems
{
    public function __construct(private PendingAgendaItems $pending) {}

    /** @param list<string>|null $itemIds */
    public function execute(?array $itemIds = null, ?User $actor = null): int
    {
        $waiting = $this->pending->waiting($this->pending->receiverIds(), $itemIds, onlyUnnotified: true);
        $groups = collect($waiting)->groupBy(fn (array $entry): string => $entry['receiver']->id.'|'.$entry['origin']->id);
        $audiences = [];
        $deliveries = [];

        foreach ($groups as $group) {
            $receiver = $group->first()['receiver'];
            $origin = $group->first()['origin'];
            $recipients = $audiences[$receiver->id] ??= GetAgendaHandoffRecipients::execute($receiver);
            if ($recipients->isNotEmpty()) {
                $deliveries[] = fn (): bool => $this->notifyGroup($receiver, $origin, $group->pluck('item.id')->all(), $recipients, $actor);
            }
        }

        return RecordNotificationDelivery::each($deliveries);
    }

    /**
     * @param  list<string>  $itemIds
     * @param  Collection<int, User>  $recipients
     */
    private function notifyGroup(Institution $receiver, Institution $origin, array $itemIds, Collection $recipients, ?User $actor): bool
    {
        return DB::transaction(function () use ($receiver, $origin, $itemIds, $recipients, $actor): bool {
            AgendaItem::query()->whereKey($itemIds)->orderBy('id')->lockForUpdate()->get(['id']);

            $stillWaiting = array_filter(
                $this->pending->waiting([$receiver->id], $itemIds, onlyUnnotified: true),
                fn (array $entry): bool => $entry['origin']->id === $origin->id,
            );

            if ($stillWaiting === []) {
                return false;
            }

            // Whoever confirmed an item is not told about it, so people may hear about different ones.
            $byItems = $recipients->toBase()
                ->reject(fn (User $recipient): bool => $actor?->is($recipient) ?? false)
                ->groupBy(fn (User $recipient): string => implode('|', array_map(
                    fn (array $entry): string => $entry['item']->id,
                    array_filter($stillWaiting, fn (array $entry): bool => $entry['item']->confirmed_by !== $recipient->id),
                )))
                ->except(['']);

            // An item nobody else hears about stays untold, so the next run can tell someone new.
            foreach ($byItems->keys()->flatMap(fn (string $key): array => explode('|', $key))->unique() as $itemId) {
                AgendaItemHandoff::query()->updateOrCreate(['origin_item_id' => $itemId, 'institution_id' => $receiver->id], ['notified_at' => now()]);
            }

            foreach ($byItems as $key => $audience) {
                $ids = explode('|', (string) $key);
                Notification::send($audience, new AgendaItemsWaitingNotification($receiver, $origin, count($ids), count($ids) === 1 ? $ids[0] : null)->beforeCommit());
            }

            return $byItems->isNotEmpty();
        });
    }
}
