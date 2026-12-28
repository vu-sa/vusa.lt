<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Meetings\ConfirmAgendaItems;
use App\Http\Controllers\AdminController;
use App\Http\Middleware\RequireAgendaItemMeeting;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Services\Meetings\PendingAgendaItems;
use App\Support\Archive\ArchiveLock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Routing\Attributes\Controllers\Middleware;

class AgendaItemConfirmationController extends AdminController
{
    #[Middleware(RequireAgendaItemMeeting::class)]
    #[Authorize('update', 'agendaItem')]
    public function store(Request $request, AgendaItem $agendaItem, PendingAgendaItems $pending): RedirectResponse
    {
        $plain = $pending->passesWithoutTemplate($agendaItem);
        if ($agendaItem->template?->definition()->requiresConfirmation() !== true && ! $plain) {
            return back();
        }

        ConfirmAgendaItems::execute($agendaItem->meeting, [$agendaItem->id], $request->user(), passWithoutTemplate: $plain);

        // Read back, so a second tap or another editor's confirmation counts as success too.
        return $agendaItem->refresh()->confirmed_at !== null
            ? back()->with('success', __('messages.agenda_item.confirmed'))
            : back()->with('error', __('messages.agenda_item.not_filled'));
    }

    #[Middleware(RequireAgendaItemMeeting::class)]
    #[Authorize('update', 'agendaItem')]
    public function destroy(AgendaItem $agendaItem): RedirectResponse
    {
        ConfirmAgendaItems::reopen($agendaItem);

        return back()->with('success', __('messages.agenda_item.confirmation_removed'));
    }

    public function storeForMeeting(Request $request, Meeting $meeting): RedirectResponse
    {
        $actor = $request->user();
        $meeting->load(['agendaItems', 'institutions.types', 'institutions.tenant']);
        ArchiveLock::authorize($meeting);
        $tenants = $meeting->institutions->pluck('tenant')->filter()->unique('id')->values();
        $editable = $meeting->agendaItems->filter(function (AgendaItem $item) use ($meeting, $actor, $tenants): bool {
            $item->setRelation('meeting', $meeting)->setRelation('tenants', $tenants);

            return $actor->can('update', $item);
        });

        abort_if($editable->isEmpty(), 403);

        $count = ConfirmAgendaItems::execute($meeting, array_values($editable->modelKeys()), $actor);

        return back()->with('success', trans_choice('messages.agenda_item.confirmed_many', $count));
    }
}
