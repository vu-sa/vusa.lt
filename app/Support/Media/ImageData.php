<?php

namespace App\Support\Media;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The single shape an image reaches the frontend in (resources/js/Types/media.ts). Forms post the
 * same shape back, so `id` is what the server attaches and the rest is what the user edited.
 *
 * @phpstan-type ImageDataArray array{id: int|null, url: string, thumb: string, srcset: string|null, width: int|null, height: int|null, focal_point: string|null, alt: string|null, author: string|null}
 */
final class ImageData
{
    /**
     * @param  (\Closure(string): string)|null  $urlFor  the address of a conversion ('' is the original), for images on a private disk
     * @return ImageDataArray
     */
    public static function fromMedia(Media $media, ?\Closure $urlFor = null): array
    {
        $urlFor ??= fn (string $conversion): string => $media->getUrl($conversion);
        $width = self::intOrNull($media->getCustomProperty('width'));
        $url = $urlFor('');

        return [
            'id' => $media->id,
            'url' => $url,
            'thumb' => $media->hasGeneratedConversion('thumb') ? $urlFor('thumb') : $url,
            'srcset' => self::srcset($media, $url, $width, $urlFor),
            'width' => $width,
            'height' => self::intOrNull($media->getCustomProperty('height')),
            'focal_point' => self::stringOrNull($media->getCustomProperty('focal_point')),
            'alt' => self::stringOrNull($media->getCustomProperty('alt')),
            'author' => self::stringOrNull($media->getCustomProperty('author')),
        ];
    }

    /** @return array<string, string|int|null> */
    public static function searchFields(?array $image, string $prefix = 'image'): array
    {
        return [
            $prefix.'_display_url' => $image['url'] ?? null,
            $prefix.'_srcset' => $image['srcset'] ?? null,
            $prefix.'_width' => $image['width'] ?? null,
            $prefix.'_height' => $image['height'] ?? null,
            $prefix.'_focal_point' => $image['focal_point'] ?? null,
        ];
    }

    /**
     * @param  \Closure(string): string  $urlFor
     *
     * Only conversions that exist on disk go in, since queued ones may still be pending. A
     * candidate never claims more pixels than the original has.
     */
    private static function srcset(Media $media, string $url, ?int $width, \Closure $urlFor): ?string
    {
        $candidates = [];

        foreach (ImageConversions::WIDTHS as $name => $conversionWidth) {
            if (! $media->hasGeneratedConversion($name)) {
                continue;
            }

            $descriptor = $width === null ? $conversionWidth : min($conversionWidth, $width);
            $candidates[$descriptor] ??= $urlFor($name);
        }

        if ($width !== null && ! isset($candidates[$width]) && $width > (array_key_last($candidates) ?? 0)) {
            $candidates[$width] = $url;
        }

        if ($candidates === []) {
            return null;
        }

        ksort($candidates);

        return collect($candidates)
            ->map(fn (string $candidateUrl, int $descriptor): string => self::encodeForSrcset($candidateUrl).' '.$descriptor.'w')
            ->implode(', ');
    }

    /**
     * File names keep their spaces and commas, which would split a srcset candidate.
     */
    private static function encodeForSrcset(string $url): string
    {
        return str_replace([' ', ','], ['%20', '%2C'], $url);
    }

    private static function intOrNull(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
