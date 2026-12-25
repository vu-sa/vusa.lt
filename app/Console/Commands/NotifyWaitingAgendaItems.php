<?php

namespace App\Console\Commands;

use App\Actions\Meetings\NotifyWaitingAgendaItems as NotifyWaitingAgendaItemsAction;
use Illuminate\Console\Command;

class NotifyWaitingAgendaItems extends Command
{
    protected $signature = 'agenda-items:notify-waiting';

    protected $description = 'Notify receiving institutions of agenda items waiting for consideration';

    public function handle(NotifyWaitingAgendaItemsAction $notify): int
    {
        $this->info('Checking for confirmed agenda items awaiting a notice.');
        $notices = $notify->execute();
        $this->info("Queued {$notices} waiting agenda item notices.");

        return self::SUCCESS;
    }
}
