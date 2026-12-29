<?php

namespace App\Services\Cadences;

use App\Actions\Cadences\ResolveCadenceWindows;
use App\Models\Cadence;
use App\Models\CadenceStart;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\User;
use App\Services\MeetingAccessService;
use Illuminate\Support\Collection;

/**
 * @phpstan-type CadenceRow array{id: string, start_date: string, end_date: string, label: string}
 * @phpstan-type MeetingLabel array{id: string, title: string, institution: array{id: string, name: string}|null}
 * @phpstan-type StartRow array{id: string, cadence_id: string, date: string, has_meeting: bool, start_meeting: MeetingLabel|null}
 */
class CadencePresenter
{
    /** @return list<CadenceRow> */
    public static function all(): array
    {
        return ResolveCadenceWindows::shared()->map(self::row(...))->all();
    }

    /** @return CadenceRow */
    public static function row(Cadence $cadence): array
    {
        return [
            'id' => $cadence->id,
            'start_date' => $cadence->start_date->toDateString(),
            'end_date' => $cadence->end_date->toDateString(),
            'label' => $cadence->label,
        ];
    }

    /** @return list<StartRow> */
    public static function starts(Institution $institution, User $viewer): array
    {
        $starts = $institution->cadenceStarts()->get();
        $meetings = self::meetings($starts->pluck('meeting_id'), $viewer);

        return $starts->map(fn (CadenceStart $start): array => [
            'id' => $start->id,
            'cadence_id' => $start->cadence_id,
            'date' => $start->date->toDateString(),
            'has_meeting' => $start->meeting_id !== null,
            'start_meeting' => $meetings->get($start->meeting_id),
        ])->all();
    }

    /**
     * @param  Collection<int, string|null>  $ids
     * @return Collection<string, MeetingLabel>
     */
    public static function meetings(Collection $ids, User $viewer): Collection
    {
        $ids = $ids->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        $query = Meeting::query()->whereKey($ids->all())->with('institutions:id,name');
        if (! $viewer->isSuperAdmin()) {
            app(MeetingAccessService::class)->visibleMeetings($query, $viewer, includePublic: false);
        }

        $meetings = [];
        foreach ($query->get() as $meeting) {
            $institution = $meeting->institutions->first();
            $meetings[$meeting->id] = [
                'id' => $meeting->id,
                'title' => $meeting->title,
                'institution' => $institution === null ? null : [
                    'id' => $institution->id,
                    'name' => (string) $institution->getTranslation('name', app()->getLocale()),
                ],
            ];
        }

        return collect($meetings);
    }
}
