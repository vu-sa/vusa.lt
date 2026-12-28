<?php

namespace App\Services\Institutions;

use App\Models\Institution;
use App\Models\Pivots\InstitutionSuccession;
use App\Models\User;
use Illuminate\Support\Arr;

class InstitutionSuccessionPresenter
{
    /**
     * Only the institutions the viewer may open, newest first.
     *
     * @return list<array{kind: 'took_over'|'handed_over', date: string, institutions: list<array{id: string, link_id: int, name: string, is_active: bool}>}>
     */
    public static function events(Institution $institution, User $viewer): array
    {
        $events = [];
        foreach (['took_over' => $institution->predecessors()->get(), 'handed_over' => $institution->successors()->get()] as $kind => $linked) {
            $byDate = [];
            foreach ($linked as $other) {
                if (! $viewer->can('viewSummary', $other)) {
                    continue;
                }
                /** @var InstitutionSuccession $link */
                $link = $other->getRelationValue('pivot');
                $byDate[$link->effective_on->toDateString()][] = [
                    'id' => $other->id,
                    'link_id' => $link->id,
                    'name' => $other->getTranslation('name', app()->getLocale()),
                    'is_active' => ! $other->isArchived(),
                ];
            }
            foreach ($byDate as $date => $institutions) {
                $events[] = ['kind' => $kind, 'date' => $date, 'institutions' => $institutions];
            }
        }

        return array_values(Arr::sortDesc($events, fn (array $event): string => $event['date']));
    }
}
