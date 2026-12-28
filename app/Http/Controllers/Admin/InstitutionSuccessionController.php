<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Http\Requests\StoreInstitutionPredecessorRequest;
use App\Models\Institution;
use App\Models\Pivots\InstitutionSuccession;
use App\Support\Activity\RelationLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class InstitutionSuccessionController extends AdminController
{
    public function store(StoreInstitutionPredecessorRequest $request, Institution $institution): RedirectResponse
    {
        RelationLog::around($institution, 'predecessors', fn (): array => self::predecessorLabels($institution), fn () => $institution->predecessors()
            ->attach($request->predecessor()->getKey(), ['effective_on' => $request->validated('effective_on')]));

        return back()->with('success', __('messages.history_updated'));
    }

    #[Authorize('update', 'institution')]
    public function destroy(Institution $institution, string $succession): RedirectResponse
    {
        $link = $institution->predecessorLinks()->findOrFail($succession);
        RelationLog::around($institution, 'predecessors', fn (): array => self::predecessorLabels($institution), fn () => $link->delete());

        return back()->with('success', __('messages.history_updated'));
    }

    /** @return list<string> */
    private static function predecessorLabels(Institution $institution): array
    {
        return $institution->predecessorLinks()->with('predecessor')->get()
            ->map(fn (InstitutionSuccession $link): string => "{$link->predecessor?->name} ({$link->effective_on->toDateString()})")
            ->values()->all();
    }
}
