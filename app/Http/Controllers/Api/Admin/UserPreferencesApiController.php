<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\Admin\TrackRecentPageRequest;
use App\Http\Requests\UpdateUIPreferencesRequest;
use Illuminate\Http\Response;

class UserPreferencesApiController extends ApiController
{
    public function updateUIPreferences(UpdateUIPreferencesRequest $request): Response
    {
        $user = $this->requireAuth($request);

        $pinnedPages = $request->validated('pinned_pages');
        if (is_array($pinnedPages)) {
            $user->setPinnedPages($pinnedPages);
        }

        if ($request->safe()->has('seasonal_decorations')) {
            $user->setSeasonalDecorations($request->safe()->boolean('seasonal_decorations'));
        }

        if ($request->safe()->has('seasonal_weather')) {
            $user->setSeasonalWeather($request->safe()->boolean('seasonal_weather'));
        }

        if ($request->safe()->has('season_tree_alias')) {
            $user->setSeasonTreeAlias($request->safe()->boolean('season_tree_alias'));
        }

        return response()->noContent();
    }

    /**
     * Record a recently visited admin page.
     */
    public function trackRecentPage(TrackRecentPageRequest $request): Response
    {
        $validated = $request->validated();

        $user = $this->requireAuth($request);

        if ($request->boolean('clear')) {
            $user->clearRecentPages();

            return response()->noContent();
        }

        $user->pushRecentPage(
            $validated['route'],
            $validated['params'] ?? [],
            $validated['title'] ?? null,
            $validated['url'] ?? null,
        );

        return response()->noContent();
    }
}
