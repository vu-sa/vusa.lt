<?php

namespace App\Http\Controllers\Admin;

use App\Actions\BuildTaskIndexQuery;
use App\Actions\ResolveOrnamentKinds;
use App\Http\Controllers\AdminController;
use App\Models\AdventDoor;
use App\Models\SeasonUnlock;
use App\Models\Task;
use App\Models\TreeOrnament;
use App\Models\TreeOrnamentHeart;
use App\Models\User;
use App\Services\EmblemPresenter;
use App\Services\ModelAuthorizer;
use App\Services\SeasonRewards;
use App\Services\TreeOrnamentPresenter;
use App\Settings\SeasonSettings;
use App\Support\ActiveSeason;
use App\Support\AdventCalendar;
use App\Support\OrnamentLooks;
use App\Support\Season;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class SeasonTreeController extends AdminController
{
    public const int FIRST_YEAR = 2026;

    public function show(Request $request, Season $season, SeasonSettings $settings, SeasonRewards $rewards, ModelAuthorizer $authorizer, ?int $year = null): Response|RedirectResponse
    {
        $now = now();
        $current = $season->current($now);

        if ($redirect = $this->archiveRedirect($season, $current, $year)) {
            return $redirect;
        }

        $tree = $this->resolveTree($season, $current, $year, $now);
        $user = $request->user();
        $live = $current?->year === $tree->year;
        $locked = ! $live || $tree->treeLocked($now);
        $ornaments = TreeOrnament::query()->where('year', $tree->year)
            ->with('user.current_duties.institution.tenant')->withCount('hearts')
            ->orderBy('id')->get();
        $own = $ornaments->firstWhere('user_id', $user->id);
        $progress = $live ? $rewards->progress($user, $tree->year, record: ! $locked) : null;
        $advent = $live ? $this->advent($tree, $user, $now) : null;
        $allowedKinds = $this->allowedKinds($user, $tree->year, $own, $locked);
        $emblems = $this->emblems($allowedKinds, $advent, $ornaments);

        return Inertia::render('Admin/Season/ShowSeasonTree', [
            'year' => $tree->year,
            'locked' => $locked,
            'locksAt' => $tree->treeLocksAt->toIso8601String(),
            'snowCover' => $tree->snowCover($now),
            'emblems' => $emblems,
            'ornaments' => TreeOrnamentPresenter::ornaments($ornaments, $user, $emblems),
            'heartedIds' => TreeOrnamentHeart::query()->where('user_id', $user->id)
                ->whereIn('tree_ornament_id', $ornaments->modelKeys())->pluck('tree_ornament_id')->all(),
            'mine' => $this->minePayload($own, $user, $emblems, $allowedKinds, $progress, $settings, $now),
            // Which task lists would show what is missing; a link never opens an empty own list.
            'rewards' => $progress === null ? null : [...$progress, 'tasks' => [
                'mine' => BuildTaskIndexQuery::hasOpenCountedReport($user, $authorizer),
                'padalinys' => $user->can('viewAny', Task::class),
            ]],
            'advent' => $advent,
            'canModerate' => $user->isSuperAdmin(),
            'stringLength' => ['min' => TreeOrnament::MIN_STRING_LENGTH, 'max' => TreeOrnament::MAX_STRING_LENGTH],
            'me' => ['id' => $user->id, 'name' => $user->name, 'alias' => ($user->ui_preferences['season_tree_alias'] ?? false) === true],
        ]);
    }

    private function archiveRedirect(Season $season, ?ActiveSeason $current, ?int $year): ?RedirectResponse
    {
        if ($year !== null || $current !== null) {
            return null;
        }

        $lastYear = $season->lastTreeYear();

        return $lastYear !== null && $lastYear >= self::FIRST_YEAR
            ? redirect()->route('seasonTree.show', ['year' => $lastYear])
            : null;
    }

    private function resolveTree(Season $season, ?ActiveSeason $current, ?int $year, CarbonInterface $now): ActiveSeason
    {
        $tree = $year === null ? $current : $season->forYear($year);

        abort_if($tree === null || $tree->year < self::FIRST_YEAR, 404);
        abort_unless($tree->year === $current?->year || $now->greaterThanOrEqualTo($tree->endsAt), 404);

        return $tree;
    }

    /** @return list<string> */
    private function allowedKinds(User $user, int $year, ?TreeOrnament $own, bool $locked): array
    {
        if ($locked) {
            return [];
        }

        $kinds = ResolveOrnamentKinds::execute($user, $year);
        if ($own !== null && ! in_array($own->kind, $kinds, true)) {
            $kinds[] = $own->kind;
        }

        return $kinds;
    }

    /**
     * @param  list<string>  $allowedKinds
     * @param  array{today: int|null, doors: list<array{day: int, kind: string|null, opensAt: string, opened: bool, empty: bool}>}|null  $advent
     * @param  Collection<int, TreeOrnament>  $ornaments
     * @return array<string, array{name: string, description: string, hung: string|null}>
     */
    private function emblems(array $allowedKinds, ?array $advent, Collection $ornaments): array
    {
        $openedDoorKinds = $advent === null ? [] : array_values(array_filter(array_column($advent['doors'], 'kind')));

        return EmblemPresenter::forKinds([...$allowedKinds, ...$openedDoorKinds, ...$ornaments->pluck('kind')->all()]);
    }

    /**
     * @param  array<string, array{name: string, description: string, hung: string|null}>  $emblems
     * @param  list<string>  $allowedKinds
     * @param  array{personal: array{unlocked: bool, green: int, total: int}, padalinys: array{unlocked: bool, tenant: string|null, tenants: list<array{name: string, green: int, total: int, needed: int}>}}|null  $progress
     * @return array<string, mixed>
     */
    private function minePayload(
        ?TreeOrnament $own,
        User $user,
        array $emblems,
        array $allowedKinds,
        ?array $progress,
        SeasonSettings $settings,
        CarbonInterface $now,
    ): array {
        $adjustUntil = $own?->hung_at->addMinutes($settings->ornament_adjust_minutes);
        $rehangAt = $own?->hung_at->addHours($settings->ornament_cooldown_hours);
        $tiers = $progress === null ? [] : array_keys(array_filter([
            SeasonUnlock::PERSONAL => $progress['personal']['unlocked'],
            SeasonUnlock::PADALINYS => $progress['padalinys']['unlocked'],
        ]));

        return [
            'ornament' => $own === null ? null : TreeOrnamentPresenter::ornament($own, $user, $emblems),
            'allowedKinds' => $allowedKinds,
            'allowedLooks' => OrnamentLooks::allowed($tiers),
            'adjustUntil' => $adjustUntil?->greaterThan($now) ? $adjustUntil->toIso8601String() : null,
            'rehangAt' => $rehangAt?->greaterThan($now) ? $rehangAt->toIso8601String() : null,
        ];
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
