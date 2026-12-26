<?php

namespace App\Actions\Media;

use App\Contracts\ImageMediaOwner;
use App\Services\ContentResolution\ContentPartResolver;
use Illuminate\Support\Facades\Cache;

class RefreshImageMedia
{
    public static function execute(ImageMediaOwner $owner, string $collection): void
    {
        $owner->refreshImageCache($collection);
        $owner->afterImageMediaChanged($collection);
        Cache::tags([ContentPartResolver::CACHE_TAG])->flush();
    }
}
