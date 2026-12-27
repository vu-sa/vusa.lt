<?php

namespace App\Support\Media;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\DefaultPathGenerator;

/**
 * An image uploaded before its record is saved is public at once, so its folder is not just the
 * media id. The token stays on the media row, because saving the record keeps the files in place.
 */
class MediaPathGenerator extends DefaultPathGenerator
{
    public const string TOKEN = 'path_token';

    /** Longer would push conversion URLs past the 125-character columns that cache them. */
    public const int TOKEN_LENGTH = 12;

    #[\Override]
    protected function getBasePath(Media $media): string
    {
        $token = $media->getCustomProperty(self::TOKEN);

        return parent::getBasePath($media).(is_string($token) && $token !== '' ? "-{$token}" : '');
    }
}
