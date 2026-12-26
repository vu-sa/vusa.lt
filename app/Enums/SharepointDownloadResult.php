<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumHelpers;

enum SharepointDownloadResult: string
{
    use HasEnumHelpers;

    case Downloaded = 'downloaded';
    case TooLarge = 'too_large';
    case Empty = 'empty';

    public function label(): string
    {
        return match ($this) {
            self::Downloaded => 'Downloaded',
            self::TooLarge => 'Too large',
            self::Empty => 'Empty',
        };
    }
}
