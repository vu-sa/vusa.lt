<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Meetings\SetAgendaItemDismissal;
use App\Http\Controllers\AdminController;
use App\Models\Institution;
use App\Models\Meeting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class PendingAgendaItemDismissalController extends AdminController
{
    #[Authorize('createFor', [Meeting::class, 'institution'])]
    public function store(Request $request, Institution $institution, string $agendaItem): RedirectResponse
    {
        SetAgendaItemDismissal::execute($institution, $agendaItem, $request->user(), dismissed: true);

        return back()->with('success', __('agenda_handoffs.dismissed'));
    }

    #[Authorize('createFor', [Meeting::class, 'institution'])]
    public function destroy(Request $request, Institution $institution, string $agendaItem): RedirectResponse
    {
        SetAgendaItemDismissal::execute($institution, $agendaItem, $request->user(), dismissed: false);

        return back()->with('success', __('agenda_handoffs.restored'));
    }
}
