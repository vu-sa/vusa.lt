<?php

namespace App\Listeners;

use App\Events\DutiableChanged;
use App\Models\Duty;
use App\Models\User;
use App\Services\ContactSearchIndexSynchronizer;
use App\Support\MorphMap;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SyncContactSearchIndexes implements ShouldQueue
{
    use InteractsWithQueue;

    public $afterCommit = true;

    public function handle(DutiableChanged $event): void
    {
        if ($event->dutiableType !== MorphMap::alias(User::class)) {
            return;
        }

        $user = User::query()->find($event->modelId);
        $duty = Duty::query()->find($event->dutyId);

        if ($duty === null) {
            $user?->searchable();

            return;
        }

        app(ContactSearchIndexSynchronizer::class)->assignmentChanged($duty, $user);
    }
}
