<?php

namespace App\Actions\Media;

use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Services\Media\PersonPhotos;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeletePersonPhoto
{
    public function __construct(private readonly PersonPhotos $photos) {}

    public function execute(User $person, int $id, User $actor): void
    {
        DB::transaction(function () use ($person, $id, $actor): void {
            $person = User::withTrashed()->lockForUpdate()->findOrFail($person->id);
            Gate::forUser($actor)->authorize('managePhotos', $person);
            $media = $this->photos->library($person)->lockForUpdate()->findOrFail($id);

            User::withTrashed()->where('profile_photo_media_id', $id)->lockForUpdate()
                ->each(fn (User $user) => $this->clear($user, 'profile_photo'));
            $this->photos->termUses($id)->with(['duty', 'user'])->lockForUpdate()
                ->each(function (Dutiable $term) use ($id): void {
                    if ($term->photo_media_id === $id) {
                        $this->clear($term, 'photo');
                    }

                    if ($term->curator_lead_photo_media_id === $id) {
                        $this->clear($term, 'curator_lead_photo');
                    }
                });

            $media->delete();
        }, attempts: 3);
    }

    private function clear(User|Dutiable $record, string $slot): void
    {
        $column = $slot.'_media_id';
        $record->getConnection()->table($record->getTable())->where('id', $record->id)->update([
            $column => null,
            'updated_at' => DB::raw('updated_at'),
        ]);
        $record->setAttribute($column, null)->syncOriginalAttribute($column);
        RefreshPersonPhoto::slot($record, $slot);
    }
}
