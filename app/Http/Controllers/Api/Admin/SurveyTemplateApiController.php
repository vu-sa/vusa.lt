<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\IndexSurveyTemplateRequest;
use App\Http\Requests\SurveyTemplateChoicesRequest;
use App\Http\Resources\SurveyTemplateChoiceResource;
use App\Http\Resources\SurveyTemplateResource;
use App\Http\Traits\ListsSurveys;
use App\Models\SurveyTemplate;
use App\Models\SurveyTemplateVersion;
use App\Support\CollectionFacetCounts;
use App\Support\Surveys\SurveyTree;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class SurveyTemplateApiController extends ApiController
{
    use ListsSurveys;

    #[Authorize('viewAny', SurveyTemplate::class)]
    public function index(IndexSurveyTemplateRequest $request): JsonResponse
    {
        $query = fn (IndexSurveyTemplateRequest $request) => $this->templateIndexQuery($request);
        $page = $query($request)->paginate($request->getPerPage());

        return $this->jsonSuccess([
            'items' => SurveyTemplateResource::collection($page->getCollection()),
            'total' => $page->total(),
            'per_page' => $page->perPage(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'facets' => CollectionFacetCounts::forRequest($request, ['kind', 'is_active', 'tenant.id'], $query),
        ]);
    }

    #[Authorize('viewAny', SurveyTemplate::class)]
    public function choices(SurveyTemplateChoicesRequest $request): JsonResponse
    {
        // Authorized in SurveyTemplateChoicesRequest: the selected survey or padalinys must be accessible.
        $query = SurveyTemplate::query()->availableTo($request->tenantId())
            ->has('versions')->with('latestVersion')
            ->when($request->validated('kind'), fn ($query, string $kind) => $query->where('kind', $kind))
            ->orderBy('id');

        $templates = $query->get()->filter(fn (SurveyTemplate $template): bool => $template->latestVersion !== null)->values();

        return $this->jsonSuccess(SurveyTemplateChoiceResource::collection($templates));
    }

    #[Authorize('useInSurvey', 'surveyTemplate')]
    public function showVersion(SurveyTemplate $surveyTemplate, SurveyTemplateVersion $version): JsonResponse
    {
        return $this->jsonSuccess([
            'id' => $version->id,
            'template_id' => $surveyTemplate->id,
            'number' => $version->number,
            'tree' => SurveyTree::fromArray($version->tree)->toArray(),
        ]);
    }
}
