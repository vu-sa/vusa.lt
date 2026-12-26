<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Http\Requests\Goals\LinkAgendaItemGoalRequest;
use App\Models\Goal;
use App\Models\Pivots\AgendaItem;
use App\Services\AgendaItemPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

/**
 * Goals pilot: an agenda item counts towards a goal as a step on the goal, dated by its meeting,
 * so the goal's history fills itself from meetings.
 */
class AgendaItemGoalController extends AdminController
{
    // Authorized in LinkAgendaItemGoalRequest: the agenda item and the selected goal.
    public function store(LinkAgendaItemGoalRequest $request, AgendaItem $agendaItem): RedirectResponse
    {
        $agendaItem->loadMissing('meeting');
        $meeting = $agendaItem->meeting;
        abort_if($meeting === null, 404);

        $goal = Goal::query()->findOrFail($request->validated('goal_id'));

        $goal->steps()->firstOrCreate(['agenda_item_id' => $agendaItem->id], [
            'title' => $agendaItem->is_private
                ? ['lt' => AgendaItemPresenter::publicTitle($agendaItem, 'lt'), 'en' => AgendaItemPresenter::publicTitle($agendaItem, 'en')]
                : ($agendaItem->getTranslations('title') ?: ['lt' => (string) $agendaItem->title]),
            'happened_on' => ($meeting->start_time ?? now())->toDateString(),
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', __('goals.messages.agenda_item_linked'));
    }

    // Unlinking deletes the goal's step, which its editors may do anyway (StepController::destroy).
    #[Authorize('update', 'goal')]
    public function destroy(AgendaItem $agendaItem, Goal $goal): RedirectResponse
    {
        $goal->steps()->where('agenda_item_id', $agendaItem->id)->get()->each->delete();

        return back()->with('success', __('goals.messages.agenda_item_unlinked'));
    }
}
