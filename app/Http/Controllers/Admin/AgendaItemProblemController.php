<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Http\Requests\StoreAgendaItemProblemRequest;
use App\Models\Pivots\AgendaItem;
use App\Models\Problem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;

/**
 * Links a problem to the agenda item where representatives raised it. The link is edited on the
 * agenda item record, not in the problem form (relations live on the record).
 */
class AgendaItemProblemController extends AdminController
{
    // Authorized in StoreAgendaItemProblemRequest: the agenda item must be bound and editable.
    public function store(StoreAgendaItemProblemRequest $request, AgendaItem $agendaItem): RedirectResponse
    {
        $agendaItem->loadMissing('meeting');
        $meeting = $agendaItem->meeting;
        abort_if($meeting === null, 404);

        $problem = Problem::query()->findOrFail($request->validated('problem_id'));

        DB::transaction(function () use ($agendaItem, $problem, $meeting): void {
            $agendaItem->syncAudited('problems', [$problem->id], detaching: false);

            // The meeting's institutions become the problem's too, within its padalinys (ProblemRequest's rule).
            $problem->syncAudited(
                'institutions',
                $meeting->institutions()
                    ->whereNull('institutions.archived_at')->where('institutions.tenant_id', $problem->tenant_id)
                    ->pluck('institutions.id')
                    ->all(),
                detaching: false,
            );
        });

        return back()->with('success', __('messages.linked'));
    }

    #[Authorize('update', 'agendaItem')]
    public function destroy(AgendaItem $agendaItem, Problem $problem): RedirectResponse
    {
        abort_unless($agendaItem->problems()->whereKey($problem->id)->exists(), 404);

        $agendaItem->detachAudited('problems', $problem->id);

        return back()->with('success', __('messages.unlinked'));
    }
}
