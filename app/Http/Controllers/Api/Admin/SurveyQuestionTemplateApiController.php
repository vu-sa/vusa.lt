<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\IndexSurveyQuestionTemplateRequest;
use App\Http\Traits\ListsSurveys;
use App\Models\SurveyQuestionTemplate;
use App\Services\Surveys\SurveyQuestionTemplatePresenter;
use App\Support\CollectionFacetCounts;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class SurveyQuestionTemplateApiController extends ApiController
{
    use ListsSurveys;

    #[Authorize('viewAny', SurveyQuestionTemplate::class)]
    public function index(IndexSurveyQuestionTemplateRequest $request): JsonResponse
    {
        $query = fn (IndexSurveyQuestionTemplateRequest $request) => $this->templateIndexQuery($request);
        $page = $query($request)->paginate($request->getPerPage());

        return $this->jsonSuccess([
            'items' => SurveyQuestionTemplatePresenter::index($page, $request->user())['data'],
            'total' => $page->total(),
            'per_page' => $page->perPage(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'facets' => CollectionFacetCounts::forRequest($request, ['type', 'is_active', 'tenant.id'], $query),
        ]);
    }
}
