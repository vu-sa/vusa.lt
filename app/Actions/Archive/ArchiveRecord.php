<?php

namespace App\Actions\Archive;

use App\Models\Duty;
use App\Models\Institution;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Services\Institutions\InstitutionDeactivationService;
use App\Tasks\Handlers\ManualTaskHandler;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Enums\ActivityEvent;

final class ArchiveRecord
{
    public function __construct(
        private readonly InstitutionDeactivationService $deactivation,
        private readonly DutyAssignmentService $assignments,
        private readonly ManualTaskHandler $tasks,
    ) {}

    public function execute(Institution|Duty $record, User $actor): void
    {
        DB::transaction(function () use ($record, $actor): void {
            if ($record instanceof Institution) {
                $this->deactivation->lockForArchive($record);
            } else {
                $this->assignments->lockDuty($record);
                $record->refreshForUpdate();
            }

            if ($record->archived_at !== null) {
                return;
            }

            $closedIds = $record instanceof Institution
                ? $this->deactivation->closeTerms($record)
                : $this->checkDutyTerms($record);

            $record->forceFill(['archived_at' => now()])->save();

            if ($record instanceof Institution) {
                $record->tasks()->incomplete()->lockForUpdate()->get()->each($this->tasks->cancel(...));
            }

            activity()->performedOn($record)->causedBy($actor)->event(ActivityEvent::Updated)
                ->withProperties(['dutiable_ids' => $closedIds])
                ->log('record_archived');
        }, 3);
    }

    /** @return list<string> */
    private function checkDutyTerms(Duty $duty): array
    {
        if ($duty->dutiables()->notEnded()->lockForUpdate()->first(['id']) !== null) {
            throw ValidationException::withMessages([
                'archived_at' => __('dutiables.assign.finish_terms_before_retiring'),
            ]);
        }

        return [];
    }
}
