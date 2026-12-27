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

            foreach ($stillWaiting as $entry) {
                AgendaItemHandoff::query()->updateOrCreate([
                    'origin_item_id' => $entry['item']->id,
                    'institution_id' => $receiver->id,
                ], ['notified_at' => now()]);
            }

            $byCount = $recipients->toBase()
                ->reject(fn (User $recipient): bool => $actor?->is($recipient) ?? false)
                ->groupBy(fn (User $recipient): int => count(array_filter(
                    $stillWaiting,
                    fn (array $entry): bool => $entry['item']->confirmed_by !== $recipient->id,
                )))
                ->except([0]);

            foreach ($byCount as $count => $audience) {
                Notification::send($audience, new AgendaItemsWaitingNotification($receiver, $origin, $count)->beforeCommit());
            }

            return $byCount->isNotEmpty();
        });
    }
}
