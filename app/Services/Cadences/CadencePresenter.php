<?php

namespace App\Services\Cadences;

use App\Models\Cadence;
use App\Models\Meeting;
use Illuminate\Database\Eloquent\Builder;

/**
 * @phpstan-type Anchor array{id: string, title: string, start_time: string, institution_id: string|null, institution_name: string|null}
 * @phpstan-type CadenceRow array{id: string, institution_id: string|null, institution_name: string|null, start_date: string, end_date: string, start_meeting: Anchor|null, end_meeting: Anchor|null, label: string}
 */
class CadencePresenter
{
    /** @return list<CadenceRow> */
    public static function all(): array
    {
        return self::rows(Cadence::query());
    }

    /** @return list<CadenceRow> */
    public static function globalLadder(): array
    {
        return self::rows(Cadence::query()->globalLadder());
    }

    /** @return list<CadenceRow> */
    public static function forInstitution(string $institutionId): array
    {
        return self::rows(Cadence::query()->forInstitution($institutionId));
    }

    /**
     * @param  Builder<Cadence>  $query
     * @return list<CadenceRow>
     */
    private static function rows(Builder $query): array
    {
        return $query
            ->with([
                'institution:id,name,alias',
                'startMeeting:id,title,start_time',
                'startMeeting.institutions:id,name',
                'endMeeting:id,title,start_time',
                'endMeeting.institutions:id,name',
            ])
            ->orderByRaw('institution_id IS NOT NULL')
            ->orderBy('institution_id')
            ->orderBy('start_date')
            ->get()
            ->map(fn (Cadence $cadence) => [
                'id' => $cadence->id,
                'institution_id' => $cadence->institution_id,
                'institution_name' => $cadence->institution?->name,
                'start_date' => $cadence->start_date->toDateString(),
                'end_date' => $cadence->end_date->toDateString(),
                'start_meeting' => self::anchorPayload($cadence->startMeeting),
                'end_meeting' => self::anchorPayload($cadence->endMeeting),
                'label' => $cadence->label,
            ])
            ->values()
            ->all();
    }

    /**
     * Enough to name the sitting a boundary came from and link back to it. The institution
     * comes along because a term may open at another body's sitting — the form only labels
     * the anchor when that institution is not the one owning the term.
     *
     * @return Anchor|null
     */
    private static function anchorPayload(?Meeting $meeting): ?array
    {
        if ($meeting === null) {
            return null;
        }

        $institution = $meeting->institutions->first();

        return [
            'id' => $meeting->id,
            'title' => $meeting->title,
            'start_time' => $meeting->start_time->toIso8601String(),
            'institution_id' => $institution?->id,
            'institution_name' => $institution?->name,
        ];
    }
}
