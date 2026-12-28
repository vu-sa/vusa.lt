<?php

namespace App\Actions\Duties;

use App\Models\Activity;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\User;

/** Finds the logged move to another institution whose earlier history still sits with this duty. */
final class SuggestDutyHistorySplit
{
    /** @return array{institution: array{id: string, name: string}, date: string}|null */
    public static function execute(Duty $duty, ?User $viewer): ?array
    {
        if ($viewer === null || ! $viewer->can('update', $duty)) {
            return null;
        }

        $move = Activity::query()->forSubject($duty)->whereNotNull('attribute_changes->old->institution_id')->latest('id')->first();
        $institution = Institution::withTrashed()->find($move?->attribute_changes?->get('old')['institution_id'] ?? null);

        if ($move === null || $institution === null || $institution->id === $duty->institution_id) {
            return null;
        }

        $date = $move->created_at->toDateString();

        if ($duty->dutiables()->whereDate('start_date', '<', $date)->doesntExist()
            || $duty->predecessors()->where('institution_id', $institution->id)->exists()) {
            return null;
        }

        return ['institution' => ['id' => $institution->id, 'name' => (string) $institution->name], 'date' => $date];
    }
}
