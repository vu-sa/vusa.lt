<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\Admin\ShowWeatherRequest;
use App\Services\CityWeather;
use Illuminate\Http\JsonResponse;

class WeatherApiController extends ApiController
{
    public function __invoke(ShowWeatherRequest $request, CityWeather $weather): JsonResponse
    {
        return $this->jsonSuccess($weather->current($request->validated('city') ?? 'vilnius'));
    }
}
