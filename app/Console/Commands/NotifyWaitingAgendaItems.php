<?php

namespace App\Console\Commands;

use App\Actions\Meetings\GetAgendaHandoffRecipients;
use App\Models\AgendaItemHandoff;
use App\Models\Institution;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use App\Notifications\AgendaItemsWaitingNotification;
use App\Services\Meetings\PendingAgendaItems;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class NotifyWaitingAgendaItems extends Command
{
    protected $signature = 'agenda-items:notify-waiting';

    protected $description = 'Notify receiving institutions of agenda items waiting for consideration';

    public function handle(PendingAgendaItems $pending): int
    {
        $cutoff = now()->subHour();
        $waiting = $pending->waiting($pending->receiverIds(), unnotifiedBefore: $cutoff);
        $groups = collect($waiting)->groupBy(fn (array $entry): string => $entry['receiver']->id.'|'.$entry['origin']->id);
        $notices = 0;
        $audiences = [];

        $this->withProgressBar($groups, function (Collection $group) use ($pending, $cutoff, &$notices, &$audiences): void {
            $receiver = $group->first()['receiver'];
            $origin = $group->first()['origin'];
            $recipients = $audiences[$receiver->id] ??= GetAgendaHandoffRecipients::execute($receiver);
            if ($recipients->isNotEmpty()) {
                $notices += (int) $this->notifyGroup($pending, $receiver, $origin, $group->pluck('item.id')->all(), $recipients, $cutoff);
            }
        });

        $this->newLine();
        $this->info("Queued {$notices} waiting agenda item notices.");

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $itemIds
     * @param  Collection<int, User>  $recipients
     */
    private function notifyGroup(
        PendingAgendaItems $pending,
        Institution $receiver,
        Institution $origin,
        array $itemIds,
        Collection $recipients,
        Carbon $cutoff,
    ): bool {
        return DB::transaction(function () use ($pending, $receiver, $origin, $itemIds, $recipients, $cutoff): bool {
            AgendaItem::query()->whereKey($itemIds)->orderBy('id')->lockForUpdate()->get(['id']);

            $stillWaiting = array_filter(
                $pending->waiting([$receiver->id], $itemIds, unnotifiedBefore: $cutoff),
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

            // Queued last: a write that fails above must not leave a sent notice unmarked.
            Notification::send($recipients, new AgendaItemsWaitingNotification($receiver, $origin, count($stillWaiting)));

            return true;
        });
    }
}
