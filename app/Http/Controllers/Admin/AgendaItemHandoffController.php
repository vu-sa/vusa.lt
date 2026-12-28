<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Models\AgendaItemHandoff;
use App\Models\Pivots\AgendaItem;
use App\Services\Meetings\PendingAgendaItems;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class AgendaItemHandoffController extends AdminController
{
    /** A hand-off has no page of its own: each reader lands on the one they may open. */
    #[Authorize('view', 'agendaItemHandoff')]
    public function show(Request $request, AgendaItemHandoff $agendaItemHandoff, PendingAgendaItems $pending): RedirectResponse
    {
        $handoff = $agendaItemHandoff;
        $user = $request->user();
        $page = fn (AgendaItem $item): RedirectResponse => to_route('agendaItems.show', ['agendaItem' => $item->id, 'thread' => $handoff->id]);

        // A receiving body may often open the original too; its own page is the one it works on.
        return match (true) {
            $handoff->agendaItem?->meeting !== null && $user->can('view', $handoff->agendaItem) => $page($handoff->agendaItem),
            $handoff->institution !== null && $pending->canHandle($user, $handoff->institution) => to_route('institutions.pendingAgendaItems.show', ['institution' => $handoff->institution_id, 'agendaItem' => $handoff->origin_item_id, 'thread' => $handoff->id]),
            default => $page($handoff->originItem),
        };
    }
}
