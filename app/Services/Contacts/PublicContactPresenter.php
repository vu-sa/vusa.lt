<?php

namespace App\Services\Contacts;

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use Illuminate\Support\Collection;

/** What anonymous visitors may see of a person: what the public cards render, nothing more. */
class PublicContactPresenter
{
    /**
     * @param  Collection<int, User>  $users
     * @return list<array{id: string, name: string, profile_photo_path: string|null}>
     */
    public static function meetingRepresentatives(Collection $users): array
    {
        $representatives = [];
        foreach ($users as $user) {
            $representatives[] = [
                'id' => (string) $user->id,
                'name' => (string) $user->name,
                'profile_photo_path' => $user->profile_photo_path,
            ];
        }

        return $representatives;
    }

    /** @return array{id: string, name: string} */
    public static function meetingInstitution(Institution $institution): array
    {
        return [
            'id' => (string) $institution->id,
            'name' => (string) $institution->name,
        ];
    }

    /**
     * Current holders of the institution's duties as the student-rep card shows them, one row per person.
     *
     * @return list<array{id: string, name: string, email: string|null, photo: string|null, focal_point: string|null}>
     */
    public static function institutionRepresentatives(Institution $institution): array
    {
        $representatives = [];
        foreach ($institution->duties as $duty) {
            /** @var Duty $duty */
            foreach ($duty->current_users as $user) {
                $id = (string) $user->id;
                if (isset($representatives[$id])) {
                    continue;
                }

                /** @var Dutiable|null $pivot */
                $pivot = $user->pivot;
                $representatives[$id] = [
                    'id' => $id,
                    'name' => (string) $user->name,
                    'email' => $duty->email ?: ($pivot?->additional_email ?: $user->email),
                    'photo' => $pivot?->additional_photo ?: $user->profile_photo_path,
                    'focal_point' => $pivot?->additional_photo_focal_point ?: $user->profile_photo_focal_point,
                ];
            }
        }

        return array_values($representatives);
    }
}
