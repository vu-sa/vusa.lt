<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ResyncTaskAssigneesForCadence;
use App\Http\Controllers\AdminController;
use App\Http\Requests\UpdateInstitutionSecretariesRequest;
use App\Models\Cadence;
use App\Models\Institution;
use App\Models\InstitutionSecretary;
use App\Support\Activity\RelationLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;

/**
 * The people nominated to look after an institution, one roster per term (O22).
 *
 * A single idempotent update rather than a CRUD trio: the roster is a set the editor
 * replaces wholesale, not rows they manage individually.
 */
class InstitutionSecretaryController extends AdminController
{
    /**
     * Replace the roster for one term.
     *
     * Rows are written through the model rather than `secretaries()->sync()`:
     * BelongsToMany attach/detach go through the raw query builder, so no model events
     * fire and InstitutionSecretary's access-cache invalidation would be skipped.
     * Same trap as the dutiables pivot — see .ai/rules/app.md.
     */
    #[Authorize('update', 'institution')]
    public function update(UpdateInstitutionSecretariesRequest $request, Institution $institution): RedirectResponse
    {
        $cadence = $request->cadence();
        $userIds = collect($request->validated('user_ids'))->unique()->values();

        DB::transaction(function () use ($institution, $cadence, $userIds): void {
            $institution = Institution::query()->lockForUpdate()->findOrFail($institution->id);
            $existing = $institution->secretaryAssignments()
                ->where('cadence_id', $cadence->id)
                ->get();

            RelationLog::around($institution, 'secretaries', fn (): array => self::secretaryLabels($institution, $cadence), function () use ($existing, $userIds, $institution, $cadence): void {
                $existing
                    ->reject(fn (InstitutionSecretary $assignment) => $userIds->contains($assignment->user_id))
                    ->each->delete();

                $userIds
                    ->diff($existing->pluck('user_id'))
                    ->each(fn (string $userId) => InstitutionSecretary::create([
                        'institution_id' => $institution->id,
                        'cadence_id' => $cadence->id,
                        'user_id' => $userId,
                    ]));
            });

            ResyncTaskAssigneesForCadence::execute($institution->fresh(), $cadence);
        });

        return back()->with('success', $this->entityMessage('updated', 'institution'));
    }

    /** @return list<string> */
    private static function secretaryLabels(Institution $institution, Cadence $cadence): array
    {
        return $institution->secretaryAssignments()->where('cadence_id', $cadence->id)->with('user:id,name')->get()
            ->map(fn (InstitutionSecretary $assignment): string => "{$assignment->user?->name} ({$cadence->label})")
            ->values()->all();
    }
}
