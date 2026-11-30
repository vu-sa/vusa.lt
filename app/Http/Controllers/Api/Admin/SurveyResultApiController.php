<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Models\Survey;
use App\Services\LimeSurvey\LimeSurveyException;
use App\Services\Surveys\SurveyResultsService;
use App\Support\Surveys\SurveyResults;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class SurveyResultApiController extends ApiController
{
    public function __construct(private readonly SurveyResultsService $results) {}

    #[Authorize('viewResults', 'survey')]
    public function index(Request $request, Survey $survey): JsonResponse
    {
        return $this->respond($request, $survey, fn (SurveyResults $results): array => [
            'is_available' => true,
            'completed' => $results->count(),
            'fetched_at' => now()->toISOString(),
            'sections' => $results->statistics(),
        ]);
    }

    #[Authorize('viewResults', 'survey')]
    public function show(Request $request, Survey $survey, int $position): JsonResponse
    {
        return $this->respond($request, $survey, function (SurveyResults $results) use ($position): array {
            $response = $results->response($position);
            abort_if($response === null, 404);

            return $response;
        });
    }

    /** @param Closure(SurveyResults): array<string, mixed> $present */
    private function respond(Request $request, Survey $survey, Closure $present): JsonResponse
    {
        try {
            $results = $this->results->fetch($survey);
        } catch (LimeSurveyException $exception) {
            $key = $exception->errorCode === LimeSurveyException::CHANGED ? 'changed' : 'unreachable';

            return $this->jsonError(__("surveys.results.{$key}"), $key === 'changed' ? 409 : 503, code: $key)
                ->header('Cache-Control', 'private, no-store');
        }

        if ($results === null) {
            $data = ['is_available' => false, 'minimum' => SurveyResultsService::minimum($survey)];
        } else {
            $data = $present($results);
            $this->results->recordView($survey, $this->requireAuth($request));
        }

        return $this->jsonSuccess($data)->header('Cache-Control', 'private, no-store');
    }
}
