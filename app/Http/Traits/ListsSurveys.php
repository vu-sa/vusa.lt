<?php

namespace App\Http\Traits;

use App\Http\Requests\IndexSurveyQuestionTemplateRequest;
use App\Http\Requests\IndexSurveyRequest;
use App\Models\Survey;
use App\Models\SurveyQuestionTemplate;
use App\Services\Surveys\SurveyAccessService;
use App\Services\TanstackTableService;
use Illuminate\Database\Eloquent\Builder;

/** The list queries shared by the pages and the JSON endpoints that refresh them. */
trait ListsSurveys
{
    use HasTanstackTables;

    /** @return Builder<Survey> */
    private function surveyIndexQuery(IndexSurveyRequest $request): Builder
    {
        return $this->applyTanstackFilters(
            Survey::query()->with(['tenant', 'createdBy:id,name'])->withCount('questions'),
            $request,
            app(TanstackTableService::class),
            ['name'],
            [
                'tenantRelation' => 'tenant',
                'permission' => 'surveys.read.padalinys',
                'permissionOrInclude' => fn (Builder $query) => app(SurveyAccessService::class)->includePendingReviews($query, $request->user()),
            ],
        );
    }

    /** @return Builder<SurveyQuestionTemplate> */
    private function templateIndexQuery(IndexSurveyQuestionTemplateRequest $request): Builder
    {
        return $this->applyTanstackFilters(
            SurveyQuestionTemplate::query()->with('tenant'),
            $request,
            app(TanstackTableService::class),
            ['title', 'question'],
            [
                'tenantRelation' => 'tenant',
                'permission' => 'surveys.read.padalinys',
                'permissionOrInclude' => fn (Builder $query) => $query->orWhereNull('tenant_id'),
            ],
        );
    }
}
