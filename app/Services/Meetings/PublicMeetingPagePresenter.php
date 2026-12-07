<?php

namespace App\Services\Meetings;

use App\Models\Institution;
use App\Models\User;
use Illuminate\Support\Collection;

/** The public meeting page shows a name and photo per representative; contacts and duty pivots stay in Mano VU SA. */
class PublicMeetingPagePresenter
{
    /**
     * @param  Collection<int, User>  $representatives
     * @return list<array{id: string, name: string, profile_photo_path: string|null}>
     */
    public static function representatives(Collection $representatives): array
    {
        $rows = [];
        foreach ($representatives as $user) {
            $rows[] = [
                'id' => $user->id,
                'name' => $user->name,
                'profile_photo_path' => $user->profile_photo_path,
            ];
        }

        return $rows;
    }

    /** @return array{id: string, name: string} */
    public static function institution(Institution $institution): array
    {
        return [
            'id' => $institution->id,
            'name' => (string) $institution->name,
        ];
    }
}
