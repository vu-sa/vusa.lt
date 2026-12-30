<?php

namespace App\Services\Media;

use App\Enums\ContentPartEnum;
use App\Enums\SystemDutyType;
use App\Models\ContentPart;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Services\SystemDutyTypes;
use App\Support\Media\ImageData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PersonPhotos
{
    /** @return Builder<Media> */
    public function library(User $person): Builder
    {
        return Media::query()->where('model_type', $person->getMorphClass())
            ->where('model_id', $person->getKey())->where('collection_name', User::PHOTOS);
    }

    /** Super admins skip the policy, so a deleted person's library is closed here too. */
    public function manages(User $actor, User $person): bool
    {
        return ! $person->trashed() && $actor->can('managePhotos', $person);
    }

    /** @return Builder<Media> */
    public function visible(User $person, User $actor, bool $lockUses = false): Builder
    {
        $photos = $this->library($person);
        if ($this->manages($actor, $person)) {
            return $photos;
        }

        if ($actor->cannot('viewPhotos', $person)) {
            return $photos->whereKey([]);
        }

        $terms = $person->dutiables()->getQuery();
        $termIds = (clone $terms)->whereNotNull('photo_media_id')->select('photo_media_id');
        $curatorLeadIds = $terms->whereNotNull('curator_lead_photo_media_id')->select('curator_lead_photo_media_id');
        if ($lockUses) {
            $termIds = $termIds->lockForUpdate()->pluck('photo_media_id');
            $curatorLeadIds = $curatorLeadIds->lockForUpdate()->pluck('curator_lead_photo_media_id');
        }

        return $photos->where(fn (Builder $query) => $query
            ->where('uploaded_by', $actor->id)
            ->orWhere('id', $person->profile_photo_media_id)
            ->orWhereIn('id', $termIds)
            ->orWhereIn('id', $curatorLeadIds));
    }

    /** @return Builder<Dutiable> */
    public function termUses(int|array $ids): Builder
    {
        return Dutiable::query()->where(fn (Builder $query) => $query
            ->whereIn('photo_media_id', (array) $ids)->orWhereIn('curator_lead_photo_media_id', (array) $ids));
    }

    public function takesCuratorLeadPhoto(?Duty $duty): bool
    {
        $ids = app(SystemDutyTypes::class)->idsWithDescendants(SystemDutyType::IntegrationCoordinator);

        return $duty !== null && $duty->loadMissing('types')->types->pluck('id')->intersect($ids)->isNotEmpty();
    }

    public function payload(User $person, User $actor): array
    {
        $full = $this->manages($actor, $person);
        $photos = $this->visible($person, $actor)->orderByDesc('created_at')->orderByDesc('id')->get();
        $uses = [];
        if ($person->profile_photo_media_id !== null) {
            $uses[$person->profile_photo_media_id][] = ['slot' => 'profile', 'dutiable_id' => null, 'label' => null];
        }

        foreach ($this->termUses($photos->modelKeys())->with(['duty' => fn ($query) => $query->withTrashed()])->orderBy('id')->get() as $term) {
            foreach (['photo_media_id' => 'term', 'curator_lead_photo_media_id' => 'curator_lead'] as $column => $slot) {
                if ($term->{$column} !== null) {
                    $uses[$term->{$column}][] = ['slot' => $slot, 'dutiable_id' => $term->id, 'label' => $term->duty?->name];
                }
            }
        }

        $uploaders = $full
            ? User::withTrashed()->whereKey($photos->pluck('uploaded_by')->filter()->unique()->all())->pluck('name', 'id')
            : collect();
        $quotes = $full ? $this->quoteCounts($photos) : [];

        return $photos->map(fn (Media $photo): array => $this->describe(
            $photo, $uses[$photo->id] ?? [], $full, $uploaders[$photo->getAttribute('uploaded_by')] ?? null, $quotes[$photo->id] ?? 0,
        ))->all();
    }

    /** @param  list<array{slot: string, dutiable_id: string|null, label: string|null}>  $uses */
    public function describe(Media $photo, array $uses, bool $full, ?string $uploader, int $quotes = 0): array
    {
        return [
            ...ImageData::fromMedia($photo),
            'uses' => $uses,
            'quotes' => $quotes,
            'uploaded_by' => $uploader,
            'uploaded_at' => $photo->created_at?->toDateString(),
            'can_edit' => $full || $uses === [],
            'can_delete' => $full,
        ];
    }

    /**
     * Quotes in articles copy the photo's address, so no reference column knows about them.
     *
     * @param  Collection<int, Media>  $photos
     * @return array<int, int>
     */
    private function quoteCounts(Collection $photos): array
    {
        if ($photos->isEmpty()) {
            return [];
        }

        $folders = $photos->mapWithKeys(fn (Media $photo): array => [
            $photo->id => '/'.basename(dirname($photo->getPathRelativeToRoot())).'/',
        ]);
        $column = 'json_content->snapshot->photoUrl';
        $urls = ContentPart::query()->where('type', ContentPartEnum::PERSON_QUOTE->label())
            ->where(fn (Builder $query) => $folders->each(fn (string $folder) => $query->orWhereLike($column, "%{$folder}%")))
            ->pluck('json_content')->map(fn (mixed $content): string => (string) data_get($content, 'snapshot.photoUrl'));

        return $folders->map(fn (string $folder): int => $urls->filter(fn (string $url): bool => str_contains($url, $folder))->count())->all();
    }
}
