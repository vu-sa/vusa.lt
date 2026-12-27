<?php

namespace App\Actions\Duties;

use App\Actions\Cadences\ResolveCadenceForDuty;
use App\Models\Duty;
use App\Models\DutyName;
use App\Models\Pivots\DutySuccession;
use App\Models\User;
use App\Services\Duties\DutyPanelPresenter;
use App\Services\DutyAccessService;
use App\Services\UserPresenter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A duty's dated history for its record page: renames, the duties it took over from or handed over
 * to, and the terms of its predecessors from before each takeover, followed back through the chain.
 */
class BuildDutyLineage
{
    private const int MAX_DEPTH = 6;

    /**
     * @return array{events: list<array{kind: 'rename', date: string, name: string|null}|array{kind: 'took_over', date: string, duties: list<array{id: string, link_id: int, name: string|null, is_active: bool, institution_name: string|null, can_fold: bool, fold_blocked_reason: string|null}>}|array{kind: 'handed_over', date: string, duties: list<array{id: string, link_id: int, name: string|null, is_active: bool, institution_name: string|null}>}>, predecessorTerms: list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, pivot: array{id: string, start_date: string, end_date: string|null, additional_photo: string|null, additional_photo_focal_point: string|null}, duty_name: string|null, via_duty_id: string, cadences: list<array{id: string, ordinal: int}>}>, predecessorCadences: list<array{id: string, label: string, start_date: string, end_date: string}>, suggestedLinkDate: string}
     */
    public static function execute(Duty $duty, ?User $viewer = null): array
    {
        $institutionDuties = LoadDutyCadenceHistory::duties($duty);
        $links = LoadDutyCadenceHistory::predecessorLinks();
        $terms = self::predecessorTerms($duty, $links, $viewer);
        $history = LoadDutyCadenceHistory::execute($duty, collect($terms)->pluck('id')->unique(), $links, $institutionDuties);
        $cadenceIds = collect();
        foreach ($terms as &$term) {
            $term['cadences'] = $history['terms'][$term['pivot']['id']] ?? [];
            $cadenceIds = $cadenceIds->merge(array_column($term['cadences'], 'id'));
        }
        unset($term);

        return [
            'events' => self::events($duty, $viewer),
            'predecessorTerms' => $terms,
            'predecessorCadences' => $history['cadences']->whereIn('id', $cadenceIds->unique())->map(DutyPanelPresenter::cadence(...))->values()->all(),
            'suggestedLinkDate' => self::suggestedLinkDate($duty),
        ];
    }

    /** @return list<array{kind: 'rename', date: string, name: string|null}|array{kind: 'took_over', date: string, duties: list<array{id: string, link_id: int, name: string|null, is_active: bool, institution_name: string|null, can_fold: bool, fold_blocked_reason: string|null}>}|array{kind: 'handed_over', date: string, duties: list<array{id: string, link_id: int, name: string|null, is_active: bool, institution_name: string|null}>}> newest first */
    private static function events(Duty $duty, ?User $viewer): array
    {
        $relations = ['institution:id,name,short_name'];
        $canUpdateDuty = (bool) $viewer?->can('update', $duty);

        $renames = $duty->formerNames->map(fn (DutyName $former) => [
            'kind' => 'rename',
            'date' => $former->used_until->toDateString(),
            'name' => self::localized($former->name),
        ]);

        $tookOver = $duty->predecessors()->with($relations)->get()
            ->groupBy(fn (Duty $predecessor) => self::link($predecessor)->effective_on->toDateString())
            ->map(fn (Collection $group, string $date) => [
                'kind' => 'took_over',
                'date' => $date,
                'duties' => $group->map(function (Duty $predecessor) use ($duty, $viewer, $canUpdateDuty): array {
                    $link = self::link($predecessor);
                    $link->setRelation('predecessor', $predecessor);
                    $link->setRelation('successor', $duty);
                    $canFold = $canUpdateDuty
                        && $viewer->can('update', $predecessor)
                        && FoldPredecessorIntoRename::isEligible($link);

                    return [
                        ...self::summary($predecessor, $link),
                        'can_fold' => $canFold,
                        'fold_blocked_reason' => $canFold ? FoldPredecessorIntoRename::blockedReason($link, $viewer) : null,
                    ];
                })->values()->all(),
            ]);

        $handedOver = $duty->successors()->with($relations)->get()
            ->groupBy(fn (Duty $successor) => self::link($successor)->effective_on->toDateString())
            ->map(fn (Collection $group, string $date) => [
                'kind' => 'handed_over',
                'date' => $date,
                'duties' => $group->map(fn (Duty $successor) => self::summary($successor, self::link($successor)))->values()->all(),
            ]);

        return $renames->concat($tookOver->values())->concat($handedOver->values())
            ->sortByDesc('date')
            ->values()
            ->all();
    }

    /**
     * Walks predecessor links back in time. Each predecessor counts only for terms begun before it
     * handed over; a predecessor that itself came from this duty (merged, then split back) stops the
     * walk there, so the partners it was merged with do not enter this duty's history.
     *
     * @return list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, pivot: array{id: string, start_date: string, end_date: string|null, additional_photo: string|null, additional_photo_focal_point: string|null}, duty_name: string|null, via_duty_id: string}>
     */
    private static function predecessorTerms(Duty $origin, Collection $links, ?User $viewer): array
    {
        $boundaries = LoadDutyCadenceHistory::predecessorBoundaries($origin->id, $links, maxDepth: self::MAX_DEPTH);
        $query = Duty::whereKey(array_keys($boundaries));
        if ($viewer !== null) {
            app(DutyAccessService::class)->visibleDuties($query, $viewer);
        }
        $predecessors = $query->with(['users', 'formerNames'])->get()->keyBy('id');

        $terms = collect();
        foreach ($predecessors as $id => $predecessor) {
            $terms = $terms->concat(self::termsBefore($predecessor, Carbon::parse($boundaries[$id])));
        }

        return $terms->sortByDesc(fn (array $term) => $term['pivot']['start_date'])->values()->all();
    }

    /** @return list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, pivot: array{id: string, start_date: string, end_date: string|null, additional_photo: string|null, additional_photo_focal_point: string|null}, duty_name: string|null, via_duty_id: string}> */
    private static function termsBefore(Duty $predecessor, Carbon $handedOverOn): array
    {
        return $predecessor->users
            ->filter(fn (User $holder) => Carbon::parse($holder->pivot->start_date)->lt($handedOverOn))
            ->map(function (User $holder) use ($predecessor): array {
                $avatar = UserPresenter::avatar($holder);

                return [
                    'id' => $avatar['id'],
                    'name' => $avatar['name'],
                    'profile_photo_path' => $avatar['profile_photo_path'],
                    'profile_photo_focal_point' => $holder->profile_photo_focal_point,
                    'pivot' => [
                        'id' => $holder->pivot->id,
                        'additional_photo' => $holder->pivot->additional_photo,
                        'additional_photo_focal_point' => $holder->pivot->additional_photo_focal_point,
                        'start_date' => Carbon::parse($holder->pivot->start_date)->toDateString(),
                        'end_date' => $holder->pivot->end_date ? Carbon::parse($holder->pivot->end_date)->toDateString() : null,
                    ],
                    'duty_name' => self::localized($predecessor->nameOn($holder->pivot->start_date)),
                    'via_duty_id' => $predecessor->id,
                ];
            })
            ->values()
            ->all();
    }

    /** The link a duty was loaded through via `predecessors()` / `successors()`. */
    private static function link(Duty $linked): DutySuccession
    {
        /** @var DutySuccession */
        return $linked->getRelation('pivot');
    }

    private static function suggestedLinkDate(Duty $duty): string
    {
        $firstStart = $duty->dutiables()->min('start_date');

        if ($firstStart !== null) {
            return Carbon::parse($firstStart)->toDateString();
        }

        return ResolveCadenceForDuty::execute($duty)?->start_date->toDateString() ?? today()->toDateString();
    }

    /** @return array{id: string, link_id: int, name: string|null, is_active: bool, institution_name: string|null} */
    private static function summary(Duty $linked, DutySuccession $link): array
    {
        return [
            'id' => $linked->id,
            'link_id' => $link->id,
            'name' => self::localized($linked->getTranslations('name')),
            'is_active' => ! $linked->isArchived(),
            'is_archived' => $linked->isArchived(),
            'archived_at' => $linked->archived_at?->toJSON(),
            'institution_name' => self::localized($linked->institution?->short_name ?: $linked->institution?->name),
        ];
    }

    /** @param  array<string, string>|string|null  $name */
    private static function localized(array|string|null $name): ?string
    {
        return is_array($name) ? ($name[app()->getLocale()] ?? $name['lt'] ?? null) : $name;
    }
}
