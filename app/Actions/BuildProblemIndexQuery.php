<?php

namespace App\Actions;

use App\Http\Requests\IndexProblemRequest;
use App\Models\Problem;
use App\Models\User;
use App\Services\ModelAuthorizer;
use Illuminate\Database\Eloquent\Builder;

final class BuildProblemIndexQuery
{
    /** @return Builder<Problem> */
    public static function execute(IndexProblemRequest $request): Builder
    {
        $query = Problem::query()->with(['tenant', 'createdBy:'.Problem::PERSON_COLUMNS, 'responsibleUser:'.Problem::PERSON_COLUMNS, 'categories', 'institutions']);

        // No permission filter: every member may browse every padalinys' problems (ProblemPolicy::viewAny).

        $filters = $request->getFilters();

        // Status filter: accept both array/string from filters JSON and direct request query
        $statusValues = $request->input('status') ?? ($filters['status'] ?? null);
        if (! empty($statusValues)) {
            $query->whereIn('status', (array) $statusValues);
        }

        // Category filter
        $categoryValues = $request->input('category') ?? ($filters['category'] ?? null);
        if (! empty($categoryValues)) {
            $query->whereHas('categories', fn ($q) => $q->whereIn('problem_categories.id', (array) $categoryValues));
        }

        // Institution filter
        $institutionValues = $request->input('institution') ?? ($filters['institution'] ?? null);
        if (! empty($institutionValues)) {
            $query->whereHas('institutions', fn ($q) => $q->whereIn('institutions.id', (array) $institutionValues));
        }

        // Tenant filter
        $tenantValues = $request->input('tenant') ?? $request->input('tenant.id') ?? ($filters['tenant.id'] ?? ($filters['tenant'] ?? null));
        if (! empty($tenantValues)) {
            $query->whereIn('tenant_id', (array) $tenantValues);
        }

        // Creator filter
        $creatorValues = $request->input('created_by') ?? ($filters['created_by'] ?? null);
        if (! empty($creatorValues)) {
            $query->whereIn('created_by', (array) $creatorValues);
        }

        $responsibleValues = $request->input('responsible_user_id') ?? ($filters['responsible_user_id'] ?? null);
        if (! empty($responsibleValues)) {
            $query->whereIn('responsible_user_id', (array) $responsibleValues);
        }

        return $query;
    }

    /**
     * Restricts trashed problem queries to padaliniai where the user may restore or permanently delete.
     *
     * @param  Builder<Problem>  $query
     * @return Builder<Problem>
     */
    public static function scopeTrash(Builder $query, User $user, ModelAuthorizer $authorizer): Builder
    {
        $deleteScope = $authorizer->scope($user, 'problems.delete.padalinys');
        $forceDeleteScope = $authorizer->scope($user, 'problems.forceDelete.padalinys');

        if ($deleteScope->isAllScope || $forceDeleteScope->isAllScope) {
            return $query;
        }

        $tenantIds = $deleteScope->tenantIds()
            ->merge($forceDeleteScope->tenantIds())
            ->unique()
            ->values()
            ->all();

        if ($tenantIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('problems.tenant_id', $tenantIds);
    }
}
