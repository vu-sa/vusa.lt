<?php

namespace App\Console\Commands;

use App\Actions\Meetings\NotifyWaitingAgendaItems as NotifyWaitingAgendaItemsAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Notify receiving institutions of agenda items waiting for consideration')]
#[Signature('agenda-items:notify-waiting')]
class NotifyWaitingAgendaItems extends Command
{
    public function handle(NotifyWaitingAgendaItemsAction $notify): int
    {
        $this->info('Checking for confirmed agenda items awaiting a notice.');
        $notices = $notify->execute();
        $this->info("Queued {$notices} waiting agenda item notices.");

        return self::SUCCESS;
    }
}
