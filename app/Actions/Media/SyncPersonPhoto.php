<?php

namespace App\Actions\Media;

use App\Models\PendingUpload;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Services\Media\PersonPhotos;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SyncPersonPhoto
{
    public function __construct(private readonly SyncImageMedia $images, private readonly PersonPhotos $photos, private readonly RefreshPersonPhoto $refresh) {}

    public function fromValidated(User|Dutiable $owner, string $slot, array $validated, string $key, User $actor): void
    {
        if (array_key_exists($key, $validated)) {
            $this->execute($owner, $slot, $validated[$key], $actor);
        }
    }

    public function termFromValidated(Dutiable $term, array $validated, User $actor): void
    {
        $this->fromValidated($term, 'photo', $validated, 'photo_media', $actor);
        $this->fromValidated($term, 'curator_lead_photo', $validated, 'curator_lead_photo_media', $actor);
    }

    public function execute(User|Dutiable $owner, string $slot, ?array $ref, User $actor): void
    {
        $relation = match (true) {
            $owner instanceof User && $slot === 'profile_photo' => 'profilePhotoMedia',
            $owner instanceof Dutiable && $slot === 'photo' => 'photoMedia',
            $owner instanceof Dutiable && $slot === 'curator_lead_photo' => 'curatorLeadPhotoMedia',
            default => throw new InvalidArgumentException("Unknown photo slot [{$slot}]."),
        };
        $column = $slot.'_media_id';

        DB::transaction(function () use ($owner, $slot, $column, $relation, $ref, $actor): void {
            $person = $this->lockPerson($owner);
            $record = $owner instanceof User ? $person : Dutiable::query()->lockForUpdate()->findOrFail($owner->id);
            abort_if($record instanceof Dutiable && ($record->dutiable_id !== $person->id || $record->dutiable_type !== $person->getMorphClass()), 409);

            if ($ref !== null && $slot === 'curator_lead_photo' && ! $this->photos->takesCuratorLeadPhoto($record->loadMissing('duty')->duty)) {
                throw ValidationException::withMessages([$slot.'_media' => __('dutiables.photos.curator_lead_type')]);
            }

            $previous = $record->{$column};
            $media = $ref === null ? null : $this->resolve($person, $actor, $ref, $previous, $slot);
            $changed = $media !== null && $this->updateProperties($media, $ref, $record, $column, $person, $actor);
            $id = $media?->id;

            if ($previous !== $id) {
                $record->getConnection()->table($record->getTable())->where('id', $record->id)->update([
                    $column => $id,
                    'updated_at' => DB::raw('updated_at'),
                ]);

                $record->setAttribute($column, $id)->syncOriginalAttribute($column)->setRelation($relation, $media);
                $record->refreshImageCache($slot);

                if ($id === null) {
                    DB::afterCommit(fn () => $this->refreshCleared($record, $column, $slot));
                }
            }

            $owner->setAttribute($column, $id)->syncOriginalAttribute($column)->setRelation($relation, $media);

            if ($media !== null && ($changed || $previous !== $id)) {
                DB::afterCommit(fn () => $this->refresh->execute($media));
            }
        }, attempts: 3);
    }

    public function refocus(Media $photo, ?string $focalPoint): void
    {
        $this->images->fillProperties($photo, ['focal_point' => $focalPoint]);
        if ($photo->isDirty()) {
            $photo->save();
            DB::afterCommit(fn () => $this->refresh->execute($photo));
        }
    }

    public function upload(User $person, array $ref, User $actor): Media
    {
        return DB::transaction(function () use ($person, $ref, $actor): Media {
            $person = $this->lockPerson($person);
            Gate::forUser($actor)->authorize('managePhotos', $person);
            $media = $this->staged($actor, (int) $ref['id'])
                ?? throw ValidationException::withMessages(['photo_media.id' => __('dutiables.photos.reference')]);
            $this->attach($person, $media, $ref, $actor);

            return $media;
        }, attempts: 3);
    }

    private function lockPerson(User|Dutiable $owner): User
    {
        $id = $owner instanceof User ? $owner->id : $owner->dutiable_id;
        abort_if($owner instanceof Dutiable && $owner->dutiable_type !== (new User)->getMorphClass(), 404);

        return User::withTrashed()->lockForUpdate()->findOrFail($id);
    }

    private function resolve(User $person, User $actor, array $ref, ?int $previous, string $slot): ?Media
    {
        if (! isset($ref['id'])) {
            return $previous === null ? null : $this->requireVisible($person, $actor, $previous, $slot);
        }

        $id = (int) $ref['id'];
        $media = $this->staged($actor, $id);
        if ($media !== null) {
            $this->attach($person, $media, $ref, $actor);

            return $media;
        }

        return $this->requireVisible($person, $actor, $id, $slot);
    }

    private function requireVisible(User $person, User $actor, int $id, string $slot): Media
    {
        return $this->photos->visible($person, $actor, lockUses: true)->lockForUpdate()->find($id)
            ?? throw ValidationException::withMessages([$slot.'_media.id' => __('dutiables.photos.reference')]);
    }

    private function staged(User $actor, int $id): ?Media
    {
        return SyncImageMedia::stagedMediaQuery($actor, $id)
            ->where('collection_name', PendingUpload::COLLECTION)->lockForUpdate()->first();
    }

    private function attach(User $person, Media $media, array $ref, User $actor): void
    {
        $media->setAttribute('uploaded_by', $actor->id);
        $this->images->attachStaged($person, User::PHOTOS, $media, $ref);
    }

    private function updateProperties(Media $media, array $ref, User|Dutiable $record, string $column, User $person, User $actor): bool
    {
        $this->images->fillProperties($media, $ref);
        if (! $media->isDirty()) {
            return false;
        }

        if (! $this->photos->manages($actor, $person) && $this->usedElsewhere($media, $record, $column)) {
            throw ValidationException::withMessages([substr($column, 0, -3) => __('dutiables.photos.shared_properties')]);
        }

        $media->save();

        return true;
    }

    private function usedElsewhere(Media $media, User|Dutiable $record, string $column): bool
    {
        return User::withTrashed()->where('profile_photo_media_id', $media->id)
            ->when($record instanceof User, fn ($query) => $query->whereKeyNot($record->id))->lockForUpdate()->first(['id']) !== null
            || Dutiable::query()->where('photo_media_id', $media->id)
                ->when($column === 'photo_media_id', fn ($query) => $query->whereKeyNot($record->id))->lockForUpdate()->first(['id']) !== null
            || Dutiable::query()->where('curator_lead_photo_media_id', $media->id)
                ->when($column === 'curator_lead_photo_media_id', fn ($query) => $query->whereKeyNot($record->id))->lockForUpdate()->first(['id']) !== null;
    }

    private function refreshCleared(User|Dutiable $record, string $column, string $slot): void
    {
        DB::transaction(function () use ($record, $column, $slot): void {
            $current = $record->newQueryWithoutScopes()->lockForUpdate()->find($record->id);
            if ($current !== null && $current->{$column} === null) {
                RefreshPersonPhoto::slot($current, $slot);
            }
        }, attempts: 3);
    }
}
