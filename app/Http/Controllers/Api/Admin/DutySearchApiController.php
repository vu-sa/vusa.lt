<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\Admin\SimilarDutiesRequest;
use App\Models\Duty;
use App\Services\DutySimilarityFinder;
use Illuminate\Http\JsonResponse;

/**
 * Warns about an existing duty before a duplicate is created — the duty
 * equivalent of UserSearchApiController::similar().
 */
class DutySearchApiController extends ApiController
{
    /**
     * Find duties that look like the one about to be created (or renamed to).
     *
     * `institution_id` is what makes a same-institution match near-certain; without
     * it only the (looser, capped) other-institution tier is checked.
     * `exclude_id` omits the duty being edited from its own results.
     */
    public function similar(SimilarDutiesRequest $request, DutySimilarityFinder $finder): JsonResponse
    {
        $actor = $this->requireAuth($request);

        if (! $actor->can('create', Duty::class)) {
            return $this->jsonForbidden();
        }

        $result = $finder->find(
            $request->string('name')->toString(),
            $request->string('institution_id')->toString() ?: null,
            $request->string('exclude_id')->toString() ?: null,
        );

        $canMerge = $actor->can('merge', Duty::class);

        $mapMatch = fn (array $match) => [
            'id' => $match['duty']->id,
            'name' => $match['duty']->name,
            'reason' => $match['reason'],
            'institution_name' => $match['duty']->institution?->name,
            'tenant_shortname' => $match['duty']->institution?->tenant?->shortname,
            'current_holder_names' => $match['duty']->relationLoaded('current_users')
                ? $match['duty']->current_users->pluck('name')->take(2)->values()
                : [],
            'is_active' => ! $match['duty']->isArchived(),
            'is_archived' => $match['duty']->isArchived(),
            'archived_at' => $match['duty']->archived_at?->toJSON(),
            'can_view' => $actor->can('view', $match['duty']),
            'can_manage' => $actor->can('update', $match['duty']),
            'can_merge' => $canMerge,
        ];

        return $this->jsonSuccess([
            'same_institution' => $result['same_institution']->map($mapMatch)->values(),
            'same_tenant' => $result['same_tenant']->map($mapMatch)->values(),
            'other_institution' => $result['other_institution']->map($mapMatch)->values(),
            'other_institution_count' => $result['other_institution_count'],
        ]);
    }
}
