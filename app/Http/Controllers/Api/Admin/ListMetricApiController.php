<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\Admin\StoreListMetricRequest;
use App\Services\ListMetricService;
use Illuminate\Http\Response;

class ListMetricApiController extends ApiController
{
    public function __construct(private readonly ListMetricService $metrics) {}

    public function store(StoreListMetricRequest $request): Response
    {
        $this->metrics->record(
            (string) $request->validated('list'),
            (string) $request->validated('view'),
        );

        return response()->noContent();
    }
}
