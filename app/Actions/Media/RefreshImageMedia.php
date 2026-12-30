<?php

namespace App\Actions\Media;

use App\Contracts\ImageMediaOwner;
use App\Services\ContentResolution\ContentPartResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class RefreshImageMedia
{
    public static function execute(Model&ImageMediaOwner $owner, string $collection): void
    {
        $owner->unsetRelation('media');
        $owner->refreshImageCache($collection);
        $owner->afterImageMediaChanged($collection);
        Cache::tags([ContentPartResolver::CACHE_TAG])->flush();
    }
}
