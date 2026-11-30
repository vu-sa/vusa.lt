<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\IndexSurveyRequest;
use App\Http\Traits\ListsSurveys;
use App\Models\Survey;
use App\Services\Surveys\SurveyPresenter;
use App\Support\CollectionFacetCounts;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class SurveyApiController extends ApiController
{
    use ListsSurveys;

    #[Authorize('viewAny', Survey::class)]
    public function index(IndexSurveyRequest $request): JsonResponse
    {
        $query = fn (IndexSurveyRequest $request) => $this->surveyIndexQuery($request);
        $page = $query($request)->paginate($request->getPerPage());

        return $this->jsonSuccess([
            'items' => SurveyPresenter::index($page, $request->user())['data'],
            'total' => $page->total(),
            'per_page' => $page->perPage(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'facets' => CollectionFacetCounts::forRequest($request, ['status', 'created_by_id', 'tenant.id'], $query),
        ]);
    }
}
