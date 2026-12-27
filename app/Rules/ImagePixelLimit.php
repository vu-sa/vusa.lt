<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

final class ImagePixelLimit implements ValidationRule
{
    public const int MAX_SIDE = 12_000;

    public const int MAX_PIXELS = 50_000_000;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value instanceof UploadedFile && str_starts_with((string) $value->getMimeType(), 'image/')
            && ! self::allows(@getimagesize($value->getPathname()))) {
            $fail('validation.image_pixel_limit')->translate();
        }
    }

    /** @param array<mixed>|false $size */
    public static function allows(array|false $size): bool
    {
        return $size !== false && min($size[0], $size[1]) > 0
            && max($size[0], $size[1]) <= self::MAX_SIDE
            && $size[0] * $size[1] <= self::MAX_PIXELS;
    }
}
