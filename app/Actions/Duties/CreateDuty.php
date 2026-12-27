<?php

namespace App\Actions\Duties;

use App\Actions\Dutiables\SyncExOfficioTargets;
use App\Models\Duty;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Support\Archive\ArchiveLock;
use App\Support\Dutiables\DutyAssignmentActor;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The one create path for the duty page and the duty wizard. */
class CreateDuty
{
    public function __construct(private readonly DutyAssignmentService $assignments) {}

    /**
     * @param  array<string, mixed>  $data  StoreDutyRequest::validated()
     */
    public function execute(array $data, User $actor): Duty
    {
        return DB::transaction(function () use ($data, $actor): Duty {
            $institutions = $this->assignments->lockDuties(Duty::query()->whereKey($data['ex_officio_target_duty_ids'] ?? [])->get(), [$data['institution_id']]);
            $institution = $institutions->get($data['institution_id']);
            if ($institution === null || $institution->trashed()) {
                throw ValidationException::withMessages(['institution_id' => __('validation.exists', ['attribute' => __('forms.field_models.institution')])]);
            }
            ArchiveLock::authorize($institution);

            $duty = new Duty;
            $duty->fill(Arr::except($data, ['types', 'current_users', 'ex_officio_target_duty_ids', 'assignable_tenants', 'base_duty_id']));
            ChooseBaseDuty::apply($duty, $data);
            $duty->save();

            $duty->syncAudited('types', $data['types'] ?? []);
            DutyAssignmentActor::as($actor, fn () => $this->assignments->batchMembershipAudits(function () use ($duty, $data, $actor): void {
                SyncExOfficioTargets::execute($duty, $data['ex_officio_target_duty_ids'] ?? []);
                $assignableTenants = $data['assignable_tenants'] ?? [];
                $duty->assignableTenants()->sync($this->assignments->buildAssignableTenantsSync($assignableTenants));
                $this->assignments->syncRepresentatives($duty, $data['current_users'] ?? [], actor: $actor);
                $this->assignments->syncTenantRepresentatives($duty, $assignableTenants, $actor);
            }));

            return $duty->load('institution', 'types', 'current_users');
        });
    }
}
