<?php

namespace App\Actions;

use App\Actions\Cadences\ResolveCadenceForInstitution;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class GetInstitutionIdsUserServes
{
    /** @return list<string> */
    public static function execute(User $user): array
    {
        return once(function () use ($user): array {
            $memberIds = Duty::query()
                ->whereHas('dutiables', fn (Builder $terms) => $terms->activeOn()->whereMorphedTo('dutiable', $user))
                ->pluck('institution_id');

            $nominations = $user->secretariedInstitutions()->withTrashed()->get(['institutions.id']);
            if ($nominations->isNotEmpty()) {
                $cadences = ResolveCadenceForInstitution::forInstitutions($nominations->pluck('id'));
                $memberIds = $memberIds->concat($nominations
                    ->filter(fn (Institution $institution): bool => $cadences[$institution->id]?->id === $institution->pivot->cadence_id)
                    ->pluck('id'));
            }

            return $memberIds->filter()->unique()->values()->all();
        });
    }
}
