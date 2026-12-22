<?php

namespace App\Services\Duties;

use App\Models\Duty;
use App\Models\Institution;
use App\Models\User;
use App\Services\ModelAuthorizer;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class DutyUserWizardPresenter
{
    /**
     * @param  Collection<int, Institution>  $institutions
     * @return list<array<string, mixed>>
     */
    public static function institutions(Collection $institutions): array
    {
        new EloquentCollection($institutions->all())->load('media');
        new EloquentCollection($institutions->pluck('duties')->collapse()
            ->flatMap(fn (Duty $duty) => $duty->current_or_upcoming_users->pluck('pivot'))->all())
            ->load('studyPrograms');

        $rows = [];
        foreach ($institutions as $institution) {
            $logo = $institution->imageData('logo')['thumb'] ?? null;
            $row = $institution->unsetRelation('media')->toArray();
            $row['logo_url'] = $logo;
            $row['duties'] = $institution->duties->map(fn (Duty $duty): array => DutyPresenter::withTermPivots(
                $duty, ['current_or_upcoming_users'], localized: true,
            ))->values()->all();
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param  Collection<int, Institution>  $institutions
     * @return list<array{duty_id: string, tenant_id: int, limit: int|null, occupied_user_ids: list<string>, ex_officio_user_ids: list<string>}>
     */
    public static function assignmentQuotas(Collection $institutions, User $actor, ModelAuthorizer $authorizer): array
    {
        $tenantIds = $authorizer->tenants($actor, 'duties.update.padalinys')->modelKeys();
        if ($tenantIds === []) {
            return [];
        }

        $delegatedDuties = [];
        foreach ($institutions as $institution) {
            foreach ($institution->duties as $duty) {
                $duty->setRelation('institution', $institution);
                $canUpdate = $actor->can('update', $duty);
                $duty->unsetRelation('institution');
                if (! $canUpdate) {
                    $delegatedDuties[] = $duty;
                }
            }
        }

        if ($delegatedDuties === []) {
            return [];
        }

        $delegated = new EloquentCollection($delegatedDuties);
        $delegated->load(['assignableTenants' => fn ($query) => $query->whereIn('tenants.id', $tenantIds)]);
        $seats = DutyAssignmentService::quotaSeatRows($delegated->modelKeys(), $tenantIds)
            ->groupBy(['duty_id', 'tenant_id']);

        $quotas = [];
        foreach ($delegated as $duty) {
            $tenantId = collect($tenantIds)->intersect($duty->assignableTenants->modelKeys())->first();
            if ($tenantId === null) {
                continue;
            }

            $rows = $seats->get($duty->id)?->get($tenantId) ?? collect();
            $limit = $duty->assignableTenants->find($tenantId)->getRelation('pivot')->quota;
            $quotas[] = [
                'duty_id' => $duty->id,
                'tenant_id' => $tenantId,
                'limit' => $limit === null ? null : (int) $limit,
                'occupied_user_ids' => $rows->pluck('dutiable_id')->unique()->values()->all(),
                'ex_officio_user_ids' => $rows->whereNotNull('via_dutiable_id')->pluck('dutiable_id')->unique()->values()->all(),
            ];
        }

        return $quotas;
    }
}
