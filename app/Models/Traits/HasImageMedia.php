<?php

namespace App\Models\Traits;

use App\Support\Media\ImageConversions;
use App\Support\Media\ImageData;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Image collections with the shared conversions and the ImageData shape. Models declare their
 * collections in registerMediaCollections() through registerImageCollection().
 *
 * @phpstan-import-type ImageDataArray from ImageData
 */
trait HasImageMedia
{
    use HasImageSlots, InteractsWithMedia;

    protected function registerImageCollection(string $name, bool $single = true): MediaCollection
    {
        $collection = $this->addMediaCollection($name)->acceptsMimeTypes(ImageConversions::MIME_TYPES);
        $collection->registerMediaConversions(fn (?Media $media = null) => ImageConversions::register($this, $media));

        return $single ? $collection->singleFile() : $collection;
    }

    protected function mediaForImageSlot(string $collection): ?Media
    {
        return $this->getFirstMedia($collection);
    }

    /**
     * @return list<ImageDataArray>
     */
    public function imageGallery(string $collection): array
    {
        return $this->getMedia($collection)
            ->map(fn (Media $media): array => ImageData::fromMedia($media))
            ->values()
            ->all();
    }
}
