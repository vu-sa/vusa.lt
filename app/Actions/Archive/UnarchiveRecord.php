<?php

namespace App\Actions\Archive;

use App\Actions\Dutiables\ReconcileExOfficioSeats;
use App\Contracts\Archivable;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Services\Institutions\InstitutionDeactivationService;
use App\Support\Dutiables\DutyAssignmentActor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Enums\ActivityEvent;

final class UnarchiveRecord
{
    public function __construct(
        private readonly InstitutionDeactivationService $deactivation,
        private readonly DutyAssignmentService $assignments,
    ) {}

    public function execute(Model&Archivable $record, User $actor): void
    {
        DB::transaction(function () use ($record, $actor): void {
            if ($record instanceof Institution) {
                $this->deactivation->lockForArchive($record);
            } elseif (! $record instanceof Duty) {
                $record->refreshForUpdate();
            } else {
                $institutions = $this->assignments->lockDuty($record);
                $record->refreshForUpdate();

                if ($institutions->get($record->institution_id)?->isArchived()) {
                    throw ValidationException::withMessages([
                        'archived_at' => __('common.archive.unarchive_institution'),
                    ]);
                }
            }

            if ($record->archived_at === null) {
                return;
            }

            $record->forceFill(['archived_at' => null])->save();

            if ($record instanceof Institution || $record instanceof Duty) {
                DutyAssignmentActor::as($actor, fn () => $record instanceof Institution
                    ? ReconcileExOfficioSeats::forInstitution($record)
                    : ReconcileExOfficioSeats::forDuty($record));
            }

            activity()->performedOn($record)->causedBy($actor)->event(ActivityEvent::Updated)->log('record_unarchived');
        }, 3);
    }
}
