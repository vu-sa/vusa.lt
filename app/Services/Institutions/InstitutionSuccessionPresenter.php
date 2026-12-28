<?php

namespace App\Services\Institutions;

use App\Models\Institution;
use App\Models\User;
use Illuminate\Support\Collection;

class InstitutionSuccessionPresenter
{
    /**
     * Only the institutions the viewer may open, newest first.
     *
     * @return list<array{kind: 'took_over'|'handed_over', date: string, institutions: list<array{id: string, link_id: int, name: string, is_active: bool}>}>
     */
    public static function events(Institution $institution, User $viewer): array
    {
        return self::grouped('took_over', $institution->predecessors()->get(), $viewer)
            ->concat(self::grouped('handed_over', $institution->successors()->get(), $viewer))
            ->sortByDesc('date')->values()->all();
    }

    /**
     * @param  Collection<int, Institution>  $linked
     * @return Collection<int, array{kind: 'took_over'|'handed_over', date: string, institutions: list<array{id: string, link_id: int, name: string, is_active: bool}>}>
     */
    private static function grouped(string $kind, Collection $linked, User $viewer): Collection
    {
        return $linked->filter(fn (Institution $other): bool => $viewer->can('viewSummary', $other))
            ->groupBy(fn (Institution $other): string => $other->pivot->effective_on->toDateString())
            ->map(fn (Collection $group, string $date): array => [
                'kind' => $kind,
                'date' => $date,
                'institutions' => $group->map(fn (Institution $other): array => [
                    'id' => $other->id,
                    'link_id' => $other->pivot->id,
                    'name' => (string) $other->name,
                    'is_active' => ! $other->isArchived(),
                ])->values()->all(),
            ])->values();
    }
}
