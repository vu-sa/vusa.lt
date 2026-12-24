<?php

namespace App\Actions;

use App\Actions\Dutiables\ReconcileExOfficioSeats;
use App\Actions\Media\SyncImageMedia;
use App\Actions\StudyPrograms\SyncProgramCommittees;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Services\Institutions\InstitutionDeactivationService;
use App\Support\Dutiables\DutyAssignmentActor;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Enums\ActivityEvent;

class UpdateInstitution
{
    public function __construct(private readonly InstitutionDeactivationService $deactivation, private readonly SyncImageMedia $syncImage) {}

    /** @param array<string, mixed> $data */
    public function execute(Institution $institution, array $data, User $actor): void
    {
        DB::transaction(function () use ($institution, $data, $actor): void {
            if (array_key_exists('is_active', $data)) {
                $termDutyIds = $this->deactivation->affectedTerms($institution)->select('duty_id');
                $duties = Duty::withTrashed()->where('institution_id', $institution->id)
                    ->orWhereIn('id', $termDutyIds)
                    ->orWhereHas('exOfficioTargetDuties', fn ($query) => $query->where($query->qualifyColumn('institution_id'), $institution->id))
                    ->get();
                app(DutyAssignmentService::class)->lockDuties($duties, [$institution->id]);
            }
            $institution->refreshForUpdate();
            $reopening = ! $institution->is_active && ! empty($data['is_active']);
            $closing = (bool) $institution->is_active && array_key_exists('is_active', $data) && ! $data['is_active'];
            $closedIds = $closing ? $this->deactivation->closeTerms($institution) : [];

            $institution->fill(Arr::except($data, ['tenant_id', 'types', 'study_program_ids', 'image_media', 'logo_media', 'keep_old_url']));
            if ($actor->isSuperAdmin()) {
                $institution->fill(Arr::only($data, ['tenant_id']));
            }
            $institution->keepsRetiredUrls = (bool) ($data['keep_old_url'] ?? true);
            $institution->save();
            if (array_key_exists('types', $data)) {
                $institution->syncAudited('types', $data['types'] ?? []);
            }
            if (array_key_exists('study_program_ids', $data)) {
                SyncProgramCommittees::forInstitution($institution, $data['study_program_ids']);
            }
            $this->syncImage->fromValidated($institution, 'image', $data, 'image_media', $actor);
            $this->syncImage->fromValidated($institution, 'logo', $data, 'logo_media', $actor);

            if ($reopening) {
                DutyAssignmentActor::as($actor, fn () => ReconcileExOfficioSeats::forInstitution($institution));
            }

            if ($closing) {
                activity()->performedOn($institution)->causedBy($actor)->event(ActivityEvent::Updated)
                    ->withProperties(['reason' => 'institution_deactivation', 'end_date' => today()->subDay()->toDateString(), 'dutiable_ids' => $closedIds])
                    ->log('institution_deactivated');
            }
        }, 3);

        if (array_key_exists('types', $data)) {
            $institution->unsetRelation('types');
            $institution->searchable();
        }
    }
}
