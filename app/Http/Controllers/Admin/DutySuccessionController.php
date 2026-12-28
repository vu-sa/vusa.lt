<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Duties\FoldPredecessorIntoRename;
use App\Actions\Duties\SplitDutyHistory;
use App\Http\Controllers\AdminController;
use App\Http\Requests\FoldDutyRenameRequest;
use App\Http\Requests\SplitDutyHistoryRequest;
use App\Http\Requests\StoreDutyPredecessorRequest;
use App\Models\Duty;
use App\Models\Pivots\DutySuccession;
use App\Support\Activity\RelationLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

/**
 * Keeps a duty's track record across splits and merges, e.g. a combined coordinator split in
 * two: the old duty stays with its own holders, linked to the duties that took over and from when.
 */
class DutySuccessionController extends AdminController
{
    public function store(StoreDutyPredecessorRequest $request, Duty $duty): RedirectResponse
    {
        RelationLog::around($duty, 'predecessors', fn (): array => self::predecessorLabels($duty), fn () => $duty->predecessors()
            ->attach($request->predecessor()->getKey(), ['effective_on' => $request->validated('effective_on')]));

        return back()->with('success', __('Ankstesnė pareigybė susieta.'));
    }

    #[Authorize('update', 'duty')]
    public function destroy(Duty $duty, string $succession): RedirectResponse
    {
        $link = $duty->predecessorLinks()->findOrFail($succession);
        RelationLog::around($duty, 'predecessors', fn (): array => self::predecessorLabels($duty), fn () => $link->delete());

        return back()->with('success', __('Ankstesnė pareigybė atsieta.'));
    }

    public function splitHistory(SplitDutyHistoryRequest $request, Duty $duty, SplitDutyHistory $split): RedirectResponse
    {
        $split->execute($duty, $request->previousInstitution(), $request->effectiveOn(), $request->user());

        return back()->with('success', __('dutiables.split.done'));
    }

    // Authorized in FoldDutyRenameRequest: the duty and its predecessor.
    public function foldRename(FoldDutyRenameRequest $request, Duty $duty): RedirectResponse
    {
        FoldPredecessorIntoRename::execute($request->link(), $request->user());

        return back()->with('success', __('Ankstesnė pareigybė sujungta su šia kaip senas pavadinimas.'));
    }

    /** @return list<string> */
    private static function predecessorLabels(Duty $duty): array
    {
        return $duty->predecessorLinks()->with('predecessor')->get()
            ->map(fn (DutySuccession $link): string => "{$link->predecessor?->name} ({$link->effective_on->toDateString()})")
            ->values()->all();
    }
}
