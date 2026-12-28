<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Models\AgendaItemHandoff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class AgendaItemHandoffController extends AdminController
{
    /** A hand-off has no page of its own: each reader lands on the one they may open. */
    #[Authorize('view', 'agendaItemHandoff')]
    public function show(Request $request, AgendaItemHandoff $agendaItemHandoff): RedirectResponse
    {
        foreach ([$agendaItemHandoff->agendaItem, $agendaItemHandoff->originItem] as $item) {
            if ($item?->meeting !== null && $request->user()->can('view', $item)) {
                return to_route('agendaItems.show', ['agendaItem' => $item->id, 'tab' => 'context']);
            }
        }

        return to_route('institutions.show', ['institution' => $agendaItemHandoff->institution_id, 'handoff' => $agendaItemHandoff->id]);
    }
}
