<?php

namespace App\Services\Duties;

use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Support\MorphMap;
use Illuminate\Support\Collection;

/** Who held a duty last, for duties nobody holds today. */
class LastDutyMembers
{
    /**
     * Everyone whose term ended on the duty's latest last day, keyed by duty. A held or never held duty has no key.
     *
     * @param  Collection<int, Duty>  $duties
     * @return array<string, list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, end_date: string}>>
     */
    public static function for(Collection $duties): array
    {
        $terms = Dutiable::query()
            ->whereIn('duty_id', $duties->pluck('id'))
            ->where('dutiable_type', MorphMap::alias(User::class))
            ->whereDate('end_date', '<', today())
            ->whereNotIn('duty_id', Dutiable::query()->select('duty_id')->activeOn())
            ->whereHas('user')
            ->with('user:id,name,profile_photo_path,profile_photo_focal_point')
            ->orderByDesc('end_date')->orderBy('id')
            ->get(['id', 'duty_id', 'dutiable_type', 'dutiable_id', 'end_date']);

        $members = [];
        foreach ($terms as $term) {
            $lastDay = $term->end_date->toDateString();
            $listed = $members[$term->duty_id] ?? [];
            if ($listed !== [] && ($listed[0]['end_date'] !== $lastDay || in_array($term->dutiable_id, array_column($listed, 'id'), true))) {
                continue;
            }

            $members[$term->duty_id][] = [
                'id' => $term->user->id,
                'name' => $term->user->name,
                'profile_photo_path' => $term->user->profile_photo_path,
                'profile_photo_focal_point' => $term->user->profile_photo_focal_point,
                'end_date' => $lastDay,
            ];
        }

        return $members;
    }
}
