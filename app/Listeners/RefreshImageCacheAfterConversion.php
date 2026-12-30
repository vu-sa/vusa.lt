<?php

namespace App\Listeners;

use App\Actions\Media\RefreshImageMedia;
use App\Actions\Media\RefreshPersonPhoto;
use App\Contracts\ImageMediaOwner;
use App\Models\User;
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
        if (! ImageConversions::areComplete($event->media)) {
            return;
        }

        if ($event->media->collection_name === User::PHOTOS && $event->media->model_type === (new User)->getMorphClass()) {
            app(RefreshPersonPhoto::class)->execute($event->media);

            return;
        }

        $owner = $event->media->model;

        if (! $owner instanceof ImageMediaOwner) {
            return;
        }

        RefreshImageMedia::execute($owner, $event->media->collection_name);
    }
}
