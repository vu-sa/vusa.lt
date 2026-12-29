<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Cadences\RecordCadenceStart;
use App\Actions\Cadences\ResolveCadenceWindows;
use App\Http\Controllers\AdminController;
use App\Http\Requests\Cadences\CadenceStartRequest;
use App\Models\CadenceStart;
use App\Models\Institution;
use App\Models\Meeting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class InstitutionCadenceStartController extends AdminController
{
    #[Authorize('createFor', [CadenceStart::class, 'institution'])]
    public function store(CadenceStartRequest $request, Institution $institution): RedirectResponse
    {
        $this->saveStart($request, $institution);

        return back()->with('success', $this->entityMessage('updated', 'institution'));
    }

    #[Authorize('update', 'cadenceStart')]
    public function update(CadenceStartRequest $request, Institution $institution, CadenceStart $cadenceStart): RedirectResponse
    {
        $this->saveStart($request, $institution, $cadenceStart);

        return back()->with('success', $this->entityMessage('updated', 'institution'));
    }

    #[Authorize('delete', 'cadenceStart')]
    public function destroy(Institution $institution, CadenceStart $cadenceStart): RedirectResponse
    {
        try {
            DB::transaction(function () use ($institution, $cadenceStart): void {
                Institution::query()->lockForUpdate()->findOrFail($institution->id);
                $starts = $institution->cadenceStarts()->get();
                ResolveCadenceWindows::ensureStartsOrdered(
                    ResolveCadenceWindows::shared(),
                    $starts->where('id', '!==', $cadenceStart->id),
                    'date',
                );
                $starts->findOrFail($cadenceStart->id)->delete();
            });
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', $this->entityMessage('updated', 'institution'));
    }

    private function saveStart(CadenceStartRequest $request, Institution $institution, ?CadenceStart $start = null): void
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $institution, $start): void {
            $meeting = isset($data['meeting_id']) ? Meeting::query()->lockForUpdate()->findOrFail($data['meeting_id']) : null;
            if ($meeting !== null) {
                Gate::authorize('view', $meeting);
            }

            RecordCadenceStart::execute(
                $institution,
                $data['cadence_id'],
                $meeting->start_time ?? (isset($data['date']) ? Carbon::parse($data['date']) : null),
                $meeting,
                $start,
                preserveMeeting: ! array_key_exists('meeting_id', $data),
            );
        });
    }
}
