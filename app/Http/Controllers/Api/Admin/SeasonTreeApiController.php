<?php

namespace App\Http\Controllers\Api\Admin;

use App\Events\SeasonTreeBroadcast;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\Admin\OpenAdventDoorRequest;
use App\Http\Requests\Api\Admin\SaveTreeOrnamentRequest;
use App\Http\Requests\Api\Admin\SaveTreePictureRequest;
use App\Http\Requests\Api\Admin\ShowSeasonWeatherRequest;
use App\Http\Requests\Api\Admin\ShowTreeOrnamentHeartsRequest;
use App\Http\Requests\Api\Admin\ToggleTreeOrnamentGreetingVisibilityRequest;
use App\Http\Requests\Api\Admin\ToggleTreeOrnamentHeartRequest;
use App\Http\Requests\Api\Admin\UpdateTreeOrnamentGreetingRequest;
use App\Models\TreeOrnament;
use App\Services\CityWeather;
use App\Services\EmblemPresenter;
use App\Services\SeasonRewards;
use App\Services\SeasonTreeMinePresenter;
use App\Services\SeasonTreePicture;
use App\Services\SeasonTreeService;
use App\Services\TreeOrnamentPresenter;
use App\Settings\SeasonSettings;
use App\Support\Season;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SeasonTreeApiController extends ApiController
{
    public function save(SaveTreeOrnamentRequest $request, int $year, SeasonTreeService $tree, SeasonRewards $rewards, SeasonSettings $settings): JsonResponse
    {
        $user = $request->user();
        $ornament = $tree->save($user, $year, $request->validated());
        $emblems = $this->broadcastSaved($request, $ornament);
        $mine = SeasonTreeMinePresenter::present(
            own: $ornament,
            user: $user,
            allowedKinds: SeasonTreeMinePresenter::allowedKinds($user, $year, $ornament),
            tiers: $rewards->tiers($user, $year),
            settings: $settings,
            now: now(),
            emblems: $emblems,
        );

        return $this->jsonSuccess([
            ...TreeOrnamentPresenter::ornament($ornament, $user, $emblems),
            'mine' => $mine,
        ]);
    }

    public function greeting(UpdateTreeOrnamentGreetingRequest $request, int $year, SeasonTreeService $tree): JsonResponse
    {
        $ornament = $tree->greeting($request->user(), $year, $request->validated('greeting'), $request->validated('border'));

        return $this->saved($request, $ornament);
    }

    public function heart(ToggleTreeOrnamentHeartRequest $request, TreeOrnament $treeOrnament, SeasonTreeService $tree): JsonResponse
    {
        $payload = $tree->toggleHeart($request->user(), $treeOrnament);
        $this->broadcast($request, new SeasonTreeBroadcast($treeOrnament->year, 'hearts', [
            'id' => $payload['id'], 'hearts' => $payload['hearts'],
        ]));

        return $this->jsonSuccess($payload);
    }

    // Authorized in ShowTreeOrnamentHeartsRequest: anyone signed in sees who gave hearts, as on the tree itself.
    public function hearts(ShowTreeOrnamentHeartsRequest $request, TreeOrnament $treeOrnament): JsonResponse
    {
        return $this->jsonSuccess(['id' => (string) $treeOrnament->id, 'users' => TreeOrnamentPresenter::hearts($treeOrnament)]);
    }

    public function hideGreeting(ToggleTreeOrnamentGreetingVisibilityRequest $request, TreeOrnament $treeOrnament, SeasonTreeService $tree): JsonResponse
    {
        $ornament = $tree->toggleGreetingVisibility($request->user(), $treeOrnament);

        return $this->saved($request, $ornament);
    }

    /** Opens a door of the viewer's advent calendar; nobody else sees it, so nothing is broadcast. */
    public function openDoor(OpenAdventDoorRequest $request, int $year, int $day, SeasonTreeService $tree): JsonResponse
    {
        $opened = $tree->openDoor($request->user(), $year, $day);

        return $this->jsonSuccess([...$opened, 'emblem' => EmblemPresenter::forKind($opened['kind'])]);
    }

    /** The weather the tree follows, for the city the viewer picked (Vilnius by default). */
    public function weather(ShowSeasonWeatherRequest $request, CityWeather $weather): JsonResponse
    {
        return $this->jsonSuccess($weather->current($request->validated('city') ?? 'vilnius'));
    }

    // Authorized in SaveTreePictureRequest: super admins save the picture the Christmas greeting shows.
    public function picture(SaveTreePictureRequest $request, int $year, SeasonTreePicture $pictures): JsonResponse
    {
        $picture = $pictures->store($request->validated('picture'), $year);

        return $this->jsonSuccess(['url' => $picture['url']]);
    }

    public function badges(Season $season): JsonResponse
    {
        $current = $season->current();

        return $this->jsonSuccess((object) ($current === null ? [] : TreeOrnamentPresenter::badges($current->year)));
    }

    private function saved(Request $request, TreeOrnament $ornament): JsonResponse
    {
        $emblems = $this->broadcastSaved($request, $ornament);

        return $this->jsonSuccess(TreeOrnamentPresenter::ornament($ornament, $request->user(), $emblems));
    }

    /** @return array<string, array{name: string, description: string, hung: string|null}> */
    private function broadcastSaved(Request $request, TreeOrnament $ornament): array
    {
        $translations = EmblemPresenter::translationsForKind($ornament->kind);
        $emblem = $translations[app()->getLocale()] ?? null;
        $emblems = $emblem === null ? [] : [$ornament->kind => $emblem];

        if ($ornament->wasRecentlyCreated || $ornament->wasChanged()) {
            $payload = TreeOrnamentPresenter::ornament($ornament, null, $emblems);
            if ($translations !== []) {
                $payload['emblem_locales'] = $translations;
            }
            $this->broadcast($request, new SeasonTreeBroadcast($ornament->year, 'saved', $payload));
        }

        return $emblems;
    }

    private function broadcast(Request $request, SeasonTreeBroadcast $event): void
    {
        $pending = broadcast($event);

        if ($request->hasHeader('X-Socket-ID')) {
            $pending->toOthers();
        }
    }
}
