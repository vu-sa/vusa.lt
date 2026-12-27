<?php

namespace App\Actions\Archive;

use App\Contracts\Archivable;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Resource;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Services\Institutions\InstitutionDeactivationService;
use App\Support\MorphMap;
use App\Tasks\Handlers\ManualTaskHandler;
use Illuminate\Database\Eloquent\Model;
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

    public function execute(Model&Archivable $record, User $actor): void
    {
        DB::transaction(function () use ($record, $actor): void {
            if ($record instanceof Institution) {
                $this->deactivation->lockForArchive($record);
            } else {
                if ($record instanceof Duty) {
                    $this->assignments->lockDuty($record);
                }
                $record->refreshForUpdate();
            }

            if ($record->archived_at !== null) {
                return;
            }

            $closedIds = $record instanceof Institution ? $this->deactivation->closeTerms($record) : [];
            $this->ensureUnused($record);

            $record->forceFill(['archived_at' => now()])->save();

            if ($record instanceof Institution) {
                $record->tasks()->incomplete()->lockForUpdate()->get()->each($this->tasks->cancel(...));
            }

            activity()->performedOn($record)->causedBy($actor)->event(ActivityEvent::Updated)
                ->withProperties($record instanceof Institution ? ['dutiable_ids' => $closedIds] : [])
                ->log('record_archived');
        }, 3);
    }

    private function ensureUnused(Model $record): void
    {
        $reason = match (true) {
            $record instanceof Duty => $record->dutiables()->notEnded()
                // Terms of deleted people are invisible to the admin, so they must not block.
                ->where('dutiable_type', MorphMap::alias(User::class))->whereIn('dutiable_id', User::query()->select('id'))
                ->lockForUpdate()->first(['id']) === null
                ? null : __('dutiables.assign.finish_terms_before_retiring'),
            $record instanceof Resource => $record->active_reservations()->exists()
                ? __('archive.unfinished_reservations') : null,
            $record instanceof DutyType, $record instanceof InstitutionType => $record->archiveBlockedReason(),
            default => null,
        };

        if ($reason !== null) {
            throw ValidationException::withMessages(['archived_at' => $reason]);
        }
    }
}
