<?php

namespace App\Http\Traits;

use App\Contracts\GuardsForceDelete;
use App\Http\Requests\BaseIndexRequest;
use App\Models\User;
use App\Services\ModelAuthorizer;
use App\Services\TanstackTableService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

trait HasTanstackTables
{
    /**
     * Apply filters and search to a query builder for TanStack tables
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query  The query builder to apply filters to
     * @param  BaseIndexRequest  $request  The request object containing filters and sorting
     * @param  TanstackTableService  $tableService  The service to apply filters with
     * @param  array  $searchableColumns  Columns to search in
     * @param  array  $options  Additional options
     * @return Builder<TModel>
     */
    protected function applyTanstackFilters(
        Builder $query,
        BaseIndexRequest $request,
        TanstackTableService $tableService,
        array $searchableColumns = [],
        array $options = []
    ): Builder {
        $sorting = $request->getSorting();

        // Apply sorting if provided
        if (! empty($sorting)) {
            $query = $tableService->applySorting($query, $sorting);
        }

        // Apply search if provided
        if ($request->has('search') && ! empty($searchableColumns)) {
            $query = $tableService->applyGlobalSearch($query, $request->input('search'), $searchableColumns);
        }

        // Apply filters if provided
        if ($request->has('filters')) {
            $filters = array_diff_key($request->getFilters(), array_flip($options['handledFilters'] ?? []));

            if (! empty($filters)) {
                $query = $tableService->applyFiltering($query, $filters);
            }
        }

        // Apply soft delete filter if showDeleted is present
        if ($request->has('showDeleted')) {
            $query = $tableService->applySoftDeleteFilter($query, $request->boolean('showDeleted'));
        }

        // Apply permission-based filtering using the ModelAuthorizer
        if (isset($options['tenantRelation']) && isset($options['permission'])) {
            $authorizer = app(ModelAuthorizer::class);
            $query = $tableService->applyPermissionFiltering(
                $query,
                $request->user(),
                $options['tenantRelation'],
                $options['permission'],
                $authorizer,
                $options['permissionOrInclude'] ?? null
            );
        }

        return $query;
    }

    /**
     * Count the soft-deleted records reachable through an already-filtered query.
     *
     * Pass the query returned by {@see applyTanstackFilters()} so the badge shown
     * on the "Show deleted" toggle matches exactly what the trashed view will list
     * (same search, filters and tenant/permission scoping).
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * Callers must pass the query *after* every scoping constraint they intend to
     * count against — including any tenant scoping a controller applies itself. When
     * the trash view is open the query already carries `onlyTrashed()`, so the count
     * re-states that constraint; it is idempotent in effect and deliberately kept
     * this way rather than counting from an earlier, less-scoped builder.
     *
     * @param  Builder<TModel>  $query  The filtered query builder
     */
    protected function getTrashedCount(Builder $query, ?TanstackTableService $tableService = null): int
    {
        return ($tableService ?? app(TanstackTableService::class))->getTrashedCount($query);
    }

    /**
     * Soft-deleted records of a collection the user may see — the count on the trash control of
     * a page whose live rows come from Typesense and so never pass through a query here.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     */
    protected function scopedTrashedCount(Builder $query, User $actor, string $tenantRelation, string $permission): int
    {
        $tableService = app(TanstackTableService::class);

        return $tableService->getTrashedCount(
            $tableService->applyPermissionFiltering($query, $actor, $tenantRelation, $permission, app(ModelAuthorizer::class))
        );
    }

    /**
     * Prepare a trash view to explain why permanent deletion is refused for each row.
     *
     * Only applies while the trash view is open, because that is the only place the
     * action is offered — and because {@see GuardsForceDelete} models
     * would otherwise run a count query per relation per row on every index request.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<int|string, string|\Closure>  $relations  `withCount()` arguments the model's reason builder counts
     * @return Builder<TModel>
     */
    protected function withForceDeleteBlockers(Builder $query, Request $request, array $relations = []): Builder
    {
        if (! $request->boolean('showDeleted')) {
            return $query;
        }

        return $relations === [] ? $query : $query->withCount($relations);
    }

    /**
     * Serialize the refusal reason onto each row of a trash view.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Collection<int, TModel>  $rows
     * @return Collection<int, TModel>
     */
    protected function appendForceDeleteBlockedReason(Collection $rows, Request $request): Collection
    {
        if (! $request->boolean('showDeleted')) {
            return $rows;
        }

        return $rows->each(function ($row): void {
            if ($row instanceof GuardsForceDelete) {
                $row->append('force_delete_blocked_reason');
            }
        });
    }
}
