<?php

namespace App\Services\Documents;

use App\Support\Media\ImageConversions;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

class ThumbnailStore
{
    public function put(string $path, string $imageBinary): void
    {
        if (! ImageConversions::isRaster($imageBinary)) {
            throw new \RuntimeException('Thumbnail source is not an image');
        }

        $image = Image::decodeBinary($imageBinary)->scaleDown(width: 600)->encodeUsingFileExtension('webp', quality: 80);
        if (! Storage::put($path, $image->toString())) {
            throw new \RuntimeException('Could not store thumbnail');
        }
    }
}
