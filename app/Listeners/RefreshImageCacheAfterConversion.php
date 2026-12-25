<?php

namespace App\Listeners;

use App\Actions\Media\RefreshImageMedia;
use App\Contracts\ImageMediaOwner;
use App\Support\Media\ImageConversions;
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

        RefreshImageMedia::execute($owner, $event->media->collection_name);
    }
}
