<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\ProblemSummaryResource;
use App\Models\Problem;
use App\Models\ProblemCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class ProblemCategoryApiController extends ApiController
{
    public const int PREVIEW_LIMIT = 20;

    /**
     * Non-trashed problems in a category for the admin preview pane, newest first.
     * Matches `problems.index` scoping (`ProblemPolicy::viewAny` grants every padalinys' problems).
     */
    #[Authorize('viewAny', ProblemCategory::class)]
    #[Authorize('viewAny', Problem::class)]
    public function problems(Request $request, ProblemCategory $problemCategory): JsonResponse
    {
        $query = $problemCategory->problems();

        $total = (clone $query)->count();
        $problems = $query
            ->with(['tenant:id,shortname', 'responsibleUser:id,name'])
            ->orderByDesc('problems.occurred_at')
            ->orderByDesc('problems.created_at')
            ->orderByDesc('problems.id')
            ->limit(self::PREVIEW_LIMIT)
            ->get();

        return $this->jsonSuccess([
            'items' => ProblemSummaryResource::collection($problems)->resolve($request),
            'total' => $total,
        ]);
    }
}
