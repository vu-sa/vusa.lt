<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ResolveOrnamentKinds;
use App\Http\Controllers\AdminController;
use App\Models\AdventDoor;
use App\Models\SeasonUnlock;
use App\Models\TreeOrnament;
use App\Models\TreeOrnamentHeart;
use App\Models\User;
use App\Services\EmblemPresenter;
use App\Services\SeasonRewards;
use App\Services\TreeOrnamentPresenter;
use App\Settings\SeasonSettings;
use App\Support\ActiveSeason;
use App\Support\AdventCalendar;
use App\Support\OrnamentLooks;
use App\Support\Season;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SeasonTreeController extends AdminController
{
    private const int FIRST_YEAR = 2026;

    public function show(Request $request, Season $season, SeasonSettings $settings, SeasonRewards $rewards, ?int $year = null): Response
    {
        $now = now();
        $current = $season->current($now);
        $tree = $year === null ? $current : $season->forYear($year);

        abort_if($tree === null || $tree->year < self::FIRST_YEAR, 404);
        abort_unless($tree->year === $current?->year || $now->greaterThanOrEqualTo($tree->endsAt), 404);

        $user = $request->user();
        $locked = $current?->year !== $tree->year || $tree->treeLocked($now);
        $ornaments = TreeOrnament::query()->where('year', $tree->year)
            ->with('user.current_duties.institution.tenant')->withCount('hearts')
            ->orderBy('id')->get();
        $own = $ornaments->firstWhere('user_id', $user->id);
        $adjustUntil = $own?->hung_at->addMinutes($settings->ornament_adjust_minutes);
        $rehangAt = $own?->hung_at->addHours($settings->ornament_cooldown_hours);
        // Only this season's tree has a calendar and earns anything; an old tree is just looked at.
        $live = $current?->year === $tree->year;
        $progress = $live ? $rewards->progress($user, $tree->year, record: true) : null;

        $allowedKinds = ResolveOrnamentKinds::execute($user, $tree->year);
        $emblems = EmblemPresenter::forKinds([...$allowedKinds, ...$ornaments->pluck('kind')->all()]);
        if ($own !== null && ! in_array($own->kind, $allowedKinds, true)) {
            $allowedKinds[] = $own->kind;
        }

        return Inertia::render('Admin/Season/ShowSeasonTree', [
            'year' => $tree->year,
            'locked' => $locked,
            'locksAt' => $tree->treeLocksAt->toIso8601String(),
            'snowCover' => $tree->snowCover($now),
            'emblems' => $emblems,
            'ornaments' => TreeOrnamentPresenter::ornaments($ornaments, $user, $emblems),
            'heartedIds' => TreeOrnamentHeart::query()->where('user_id', $user->id)
                ->whereIn('tree_ornament_id', $ornaments->modelKeys())->pluck('tree_ornament_id')->all(),
            'mine' => [
                'ornament' => $own === null ? null : TreeOrnamentPresenter::ornament($own, $user, $emblems),
                'allowedKinds' => $locked ? [] : $allowedKinds,
                'allowedLooks' => OrnamentLooks::allowed($progress === null ? [] : array_keys(array_filter([
                    SeasonUnlock::PERSONAL => $progress['personal']['unlocked'],
                    SeasonUnlock::PADALINYS => $progress['padalinys']['unlocked'],
                ]))),
                'adjustUntil' => $adjustUntil?->greaterThan($now) ? $adjustUntil->toIso8601String() : null,
                'rehangAt' => $rehangAt?->greaterThan($now) ? $rehangAt->toIso8601String() : null,
            ],
            'rewards' => $progress,
            'advent' => $live ? $this->advent($tree, $user, $now) : null,
            'canModerate' => $user->isSuperAdmin(),
            'stringLength' => ['min' => TreeOrnament::MIN_STRING_LENGTH, 'max' => TreeOrnament::MAX_STRING_LENGTH],
            'me' => ['id' => $user->id, 'name' => $user->name, 'alias' => ($user->ui_preferences['season_tree_alias'] ?? false) === true],
        ]);
    }

    /** @return array{today: int|null, doors: list<array{day: int, kind: string|null, opensAt: string, opened: bool, empty: bool}>} */
    private function advent(ActiveSeason $season, User $user, CarbonInterface $now): array
    {
        $opened = AdventDoor::query()->where('year', $season->year)->where('user_id', $user->id)->pluck('day')->all();
        $doors = [];

        foreach (range(1, AdventCalendar::DOORS) as $day) {
            $doors[] = [
                'day' => $day,
                // What is behind a door stays a surprise until it opens.
                'kind' => in_array($day, $opened, true) ? AdventCalendar::kindFor($day) : null,
                'opensAt' => AdventCalendar::opensAt($season, $day)->toIso8601String(),
                'opened' => in_array($day, $opened, true),
                'empty' => AdventCalendar::kindFor($day) === null,
            ];
        }

        return ['today' => AdventCalendar::today($season, $now), 'doors' => $doors];
    }
}
