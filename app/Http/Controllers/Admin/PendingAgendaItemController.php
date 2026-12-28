<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Http\Requests\ShowPendingAgendaItemRequest;
use App\Models\Institution;
use App\Models\Meeting;
use App\Services\Meetings\PendingAgendaItems;
use App\Services\Meetings\PendingAgendaItemsPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PendingAgendaItemController extends AdminController
{
    /** The receiving body's page for an item until one of its meetings considers it. */
    #[Authorize('createFor', [Meeting::class, 'institution'])]
    public function show(ShowPendingAgendaItemRequest $request, Institution $institution, string $agendaItem, PendingAgendaItems $pending): InertiaResponse|RedirectResponse
    {
        $received = $pending->received($institution, $agendaItem);
        abort_if($received === null, 404);

        $listed = $received['handoff']?->agendaItem;
        if ($listed?->meeting !== null) {
            return to_route('agendaItems.show', ['agendaItem' => $listed->id, ...$request->validated()]);
        }

        return Inertia::render('Admin/Representation/ShowPendingAgendaItem', [
            'item' => PendingAgendaItemsPresenter::received($received, $request->user()),
            'institution' => PendingAgendaItemsPresenter::receiver($institution),
            'upcomingMeeting' => PendingAgendaItemsPresenter::upcomingMeeting($institution, $request->user()),
        ]);
    }
}
