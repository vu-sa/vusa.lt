<?php

namespace App\Actions\Media;

use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Services\Media\PersonPhotos;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class RefreshPersonPhoto
{
    public function __construct(private readonly PersonPhotos $photos) {}

    public function execute(Media $media): void
    {
        DB::transaction(function () use ($media): void {
            User::withTrashed()->lockForUpdate()->find(Media::query()->whereKey($media->id)->value('model_id'));
            $current = Media::query()->lockForUpdate()->find($media->id);
            if ($current?->collection_name !== User::PHOTOS || $current->model_type !== (new User)->getMorphClass()) {
                return;
            }

            User::withTrashed()->where('profile_photo_media_id', $current->id)->lockForUpdate()
                ->each(fn (User $user) => self::slot($user->setRelation('profilePhotoMedia', $current), 'profile_photo'));
            $this->photos->termUses($current->id)->with(['duty', 'user'])->lockForUpdate()
                ->each(function (Dutiable $term) use ($current): void {
                    if ($term->photo_media_id === $current->id) {
                        self::slot($term->setRelation('photoMedia', $current), 'photo');
                    }

                    if ($term->curator_lead_photo_media_id === $current->id) {
                        self::slot($term->setRelation('curatorLeadPhotoMedia', $current), 'curator_lead_photo');
                    }
                });
        }, attempts: 3);
    }

    public static function slot(User|Dutiable $owner, string $slot): void
    {
        $owner->refreshImageCache($slot);
        DB::afterCommit(fn () => $owner->afterImageMediaChanged($slot));
    }
}
