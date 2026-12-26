<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumHelpers;

enum DocumentContentStatus: string
{
    use HasEnumHelpers;

    case Extracted = 'extracted';
    case NoText = 'no_text';
    case Unsupported = 'unsupported';
    case TooLarge = 'too_large';
    case Failed = 'failed';

    public function isFinal(): bool
    {
        return $this !== self::Failed;
    }

    /**
     * @return list<string>
     */
    public static function finalValues(): array
    {
        return array_values(array_map(
            static fn (self $status): string => $status->value,
            array_filter(self::cases(), static fn (self $status): bool => $status->isFinal()),
        ));
    }

    public function label(): string
    {
        return match ($this) {
            self::Extracted => 'Extracted',
            self::NoText => 'No text',
            self::Unsupported => 'Unsupported',
            self::TooLarge => 'Too large',
            self::Failed => 'Failed',
        };
    }
}
