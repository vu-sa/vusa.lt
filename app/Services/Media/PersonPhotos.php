<?php

namespace App\Services\Media;

use App\Enums\SystemDutyType;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Services\SystemDutyTypes;
use App\Support\Media\ImageData;
use Illuminate\Database\Eloquent\Builder;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PersonPhotos
{
    /** @return Builder<Media> */
    public function library(User $person): Builder
    {
        return Media::query()->where('model_type', $person->getMorphClass())
            ->where('model_id', $person->getKey())->where('collection_name', User::PHOTOS);
    }

    /** @return Builder<Media> */
    public function visible(User $person, User $actor, bool $lockUses = false): Builder
    {
        $photos = $this->library($person);
        if ($actor->can('managePhotos', $person)) {
            return $photos;
        }

        if ($actor->cannot('viewPhotos', $person)) {
            return $photos->whereKey([]);
        }

        $terms = $person->dutiables()->getQuery();
        $termIds = (clone $terms)->whereNotNull('photo_media_id')->select('photo_media_id');
        $curatorsIds = $terms->whereNotNull('curators_photo_media_id')->select('curators_photo_media_id');
        if ($lockUses) {
            $termIds = $termIds->lockForUpdate()->pluck('photo_media_id');
            $curatorsIds = $curatorsIds->lockForUpdate()->pluck('curators_photo_media_id');
        }

        return $photos->where(fn (Builder $query) => $query
            ->where('custom_properties->uploaded_by', (string) $actor->id)
            ->orWhere('id', $person->profile_photo_media_id)
            ->orWhereIn('id', $termIds)
            ->orWhereIn('id', $curatorsIds));
    }

    /** @return Builder<Dutiable> */
    public function termUses(int|array $ids): Builder
    {
        return Dutiable::query()->where(fn (Builder $query) => $query
            ->whereIn('photo_media_id', (array) $ids)->orWhereIn('curators_photo_media_id', (array) $ids));
    }

    public function takesCuratorsPhoto(?Duty $duty): bool
    {
        $ids = app(SystemDutyTypes::class)->idsWithDescendants(SystemDutyType::IntegrationCoordinator);

        return $duty !== null && $duty->loadMissing('types')->types->pluck('id')->intersect($ids)->isNotEmpty();
    }

    public function payload(User $person, User $actor): array
    {
        $full = $actor->can('managePhotos', $person);
        $photos = $this->visible($person, $actor)->orderByDesc('created_at')->orderByDesc('id')->get();
        $uses = [];
        if ($person->profile_photo_media_id !== null) {
            $uses[$person->profile_photo_media_id][] = ['slot' => 'profile', 'dutiable_id' => null, 'label' => null];
        }

        foreach ($this->termUses($photos->modelKeys())->with(['duty' => fn ($query) => $query->withTrashed()])->orderBy('id')->get() as $term) {
            foreach (['photo_media_id' => 'term', 'curators_photo_media_id' => 'curators'] as $column => $slot) {
                if ($term->{$column} !== null) {
                    $uses[$term->{$column}][] = ['slot' => $slot, 'dutiable_id' => $term->id, 'label' => $term->duty?->name];
                }
            }
        }

        return $photos->map(fn (Media $photo): array => $this->describe($photo, $uses[$photo->id] ?? [], $full))->all();
    }

    /** @param  list<array{slot: string, dutiable_id: string|null, label: string|null}>  $uses */
    public function describe(Media $photo, array $uses, bool $full): array
    {
        return [
            ...ImageData::fromMedia($photo),
            'uses' => $uses,
            'can_edit' => $full || $uses === [],
            'can_delete' => $full,
        ];
    }
}
