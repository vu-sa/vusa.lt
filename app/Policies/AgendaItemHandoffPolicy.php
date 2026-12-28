<?php

namespace App\Policies;

use App\Models\AgendaItemHandoff;
use App\Models\User;
use App\Services\Meetings\PendingAgendaItems;
use Illuminate\Support\Facades\Gate;

/**
 * Both bodies read and write a hand-off's comments. Seeing them opens neither item, and
 * there is no `update`, so one body never moderates what the other wrote.
 */
class AgendaItemHandoffPolicy
{
    public function __construct(private readonly PendingAgendaItems $pending) {}

    public function view(User $user, AgendaItemHandoff $handoff): bool
    {
        $gate = Gate::forUser($user);

        foreach ([$handoff->originItem, $handoff->agendaItem] as $item) {
            if ($item?->meeting !== null && $gate->allows('view', $item)) {
                return true;
            }
        }

        return $handoff->originItem->meeting !== null
            && $handoff->institution !== null
            && $this->pending->canHandle($user, $handoff->institution);
    }
}
