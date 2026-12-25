<?php

namespace App\Listeners;

use App\Contracts\ImageMediaOwner;
use App\Services\ContentResolution\ContentPartResolver;
use App\Support\Media\ImageConversions;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;

/**
 * Cached image URLs point at the original until the queued conversions exist; once the last one
 * finishes this swaps them in and republishes the owner, whose srcset changed even when the URL did not.
 */
class RefreshImageCacheAfterConversion
{
    public function handle(ConversionHasBeenCompletedEvent $event): void
    {
        $owner = $event->media->model;

        if (! $owner instanceof ImageMediaOwner || ! ImageConversions::areComplete($event->media)) {
            return;
        }

        $collection = $event->media->collection_name;
        $owner->refreshImageCache($collection);
        $owner->afterImageMediaChanged($collection);
        Cache::tags([ContentPartResolver::CACHE_TAG])->flush();
    }
}
