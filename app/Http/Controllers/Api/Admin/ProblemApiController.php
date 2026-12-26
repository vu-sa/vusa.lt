<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\BuildProblemIndexQuery;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\IndexProblemRequest;
use App\Http\Traits\HasTanstackTables;
use App\Models\Problem;
use App\Services\ModelAuthorizer;
use App\Services\TanstackTableService;
use App\Support\CollectionFacetCounts;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class ProblemApiController extends ApiController
{
    use HasTanstackTables;

    public function __construct(
        private ModelAuthorizer $authorizer,
        private TanstackTableService $tableService,
    ) {}

    #[Authorize('viewAny', Problem::class)]
    public function index(IndexProblemRequest $request): JsonResponse
    {
        $query = function (IndexProblemRequest $request) {
            $builder = $this->applyTanstackFilters(
                BuildProblemIndexQuery::execute($request),
                $request,
                $this->tableService,
                ['title', 'description'],
                ['applySortBeforePagination' => true]
            );

            return $request->getShowDeleted()
                ? BuildProblemIndexQuery::scopeTrash($builder, $request->user(), $this->authorizer)
                : $builder;
        };
        $problems = $query($request)->paginate($request->getPerPage());

        return $this->jsonSuccess([
            'items' => $problems->getCollection()->map(fn (Problem $problem): array => [
                ...$problem->toFullArray(),
                'can_update' => $request->user()->can('update', $problem),
                'can_delete' => $request->user()->can('delete', $problem),
                'can_restore' => $request->user()->can('restore', $problem),
                'can_force_delete' => $request->user()->can('forceDelete', $problem),
            ])->values(),
            'total' => $problems->total(),
            'per_page' => $problems->perPage(),
            'current_page' => $problems->currentPage(),
            'last_page' => $problems->lastPage(),
            'facets' => CollectionFacetCounts::forRequest($request, ['status', 'category', 'institution', 'tenant.id'], $query),
        ]);
    }
}
