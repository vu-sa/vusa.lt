<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ResyncTaskAssigneesForCadence;
use App\Http\Controllers\AdminController;
use App\Http\Requests\Cadences\UpdateCadenceFollowersRequest;
use App\Models\Duty;
use App\Models\Institution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InstitutionCadenceFollowerController extends AdminController
{
    #[Authorize('view', 'institution')]
    public function update(UpdateCadenceFollowersRequest $request, Institution $institution): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($institution, $data): void {
            $institutions = Institution::query()
                ->where(fn ($query) => $query->whereKey([$institution->id, ...$data['institution_ids']])
                    ->orWhere('cadence_institution_id', $institution->id))
                ->with('tenant')->orderBy('id')->lockForUpdate()->get();
            abort_unless($institutions->contains('id', $institution->id), 404);

            $duties = Duty::query()
                ->where(fn ($query) => $query->whereKey($data['duty_ids'])->orWhere('cadence_institution_id', $institution->id))
                ->with('institution.tenant')->orderBy('id')->lockForUpdate()->get();

            abort_if($duties->whereIn('id', $data['duty_ids'])->count() !== count($data['duty_ids'])
                || $institutions->whereIn('id', $data['institution_ids'])->count() !== count($data['institution_ids']), 404);

            $changedInstitutions = collect();
            foreach ([
                [$institutions->where('id', '!==', $institution->id), $data['institution_ids']],
                [$duties, $data['duty_ids']],
            ] as [$records, $selected]) {
                foreach ($records as $record) {
                    if (in_array($record->id, $selected, true)) {
                        Gate::authorize('update', $record);
                        $record->cadence_institution_id = $institution->id;
                    } elseif (Gate::allows('update', $record)) {
                        $record->cadence_institution_id = null;
                    }

                    if ($record->isDirty('cadence_institution_id')) {
                        if ($record instanceof Institution) {
                            $record->resyncCadenceWindowsOnSave = false;
                            $changedInstitutions->push($record->id);
                        }
                        $record->save();
                    }
                }
            }

            if ($changedInstitutions->isNotEmpty()) {
                ResyncTaskAssigneesForCadence::institutionWindowsChanged($changedInstitutions);
            }
        });

        return back();
    }
}
