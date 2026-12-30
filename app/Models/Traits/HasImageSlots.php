<?php

namespace App\Models\Traits;

use App\Support\Media\ImageData;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** @phpstan-import-type ImageDataArray from ImageData */
trait HasImageSlots
{
    abstract protected function mediaForImageSlot(string $collection): ?Media;

    protected function referencedImage(string $relation, ?int $id): ?Media
    {
        if ($id === null) {
            return null;
        }

        if ($this->relationLoaded($relation) && $this->getRelation($relation)?->getKey() !== $id) {
            $this->unsetRelation($relation);
        }

        return $this->loadMissing($relation)->getRelation($relation);
    }

    /**
     * @return ImageDataArray|null
     */
    public function imageData(string $collection): ?array
    {
        $media = $this->mediaForImageSlot($collection);

        return $media !== null ? ImageData::fromMedia($media) : null;
    }

    /**
     * Called after a form changed a collection, and again once its conversions finish. Media writes
     * fire no owner model events, so reindexing and cache flushes hang off this.
     */
    public function afterImageMediaChanged(string $collection): void {}

    /**
     * Owner columns that mirror a collection for readers that cannot eager-load media, keyed by
     * collection: `url`, the `conversion` whose URL it holds, and optionally `focal` and `author`.
     *
     * @return array<string, array{url: string, conversion: string, focal?: string, author?: string}>
     */
    public function imageCacheColumns(): array
    {
        return [];
    }

    /**
     * Writes the conversion's URL (the original until the conversion exists) and the image's
     * properties into the cache columns. A mirror, not an edit: no events, no updated_at.
     */
    public function refreshImageCache(string $collection): bool
    {
        $columns = $this->imageCacheColumns()[$collection] ?? null;

        if ($columns === null) {
            return false;
        }

        $media = $this->mediaForImageSlot($collection);
        $url = null;

        if ($media !== null) {
            $url = self::relativeImageUrl($media->hasGeneratedConversion($columns['conversion'])
                ? $media->getUrl($columns['conversion'])
                : $media->getUrl());
        }

        $values = [$columns['url'] => $url];

        foreach (['focal' => 'focal_point', 'author' => 'author'] as $key => $property) {
            if (isset($columns[$key])) {
                $value = $media?->getCustomProperty($property);
                $values[$columns[$key]] = is_string($value) && $value !== '' ? $value : null;
            }
        }

        $this->forceFill($values);
        $dirty = array_intersect_key($this->getDirty(), $values);

        if ($dirty === []) {
            return false;
        }

        $this->getConnection()->table($this->getTable())->where($this->getKeyName(), $this->getKey())->update([
            ...$dirty,
            'updated_at' => DB::raw('updated_at'),
        ]);
        $this->syncOriginalAttributes(array_keys($dirty));

        return true;
    }

    /**
     * Relative, so a URL cached on production also resolves on staging, where public/uploads
     * links to production's storage.
     */
    private static function relativeImageUrl(string $url): string
    {
        $appUrl = rtrim((string) config('app.url'), '/');

        return $appUrl !== '' && str_starts_with($url, $appUrl.'/') ? substr($url, strlen($appUrl)) : $url;
    }
}
