<?php

namespace App\Enums;

enum StudyLanguage: string
{
    case Lithuanian = 'lt';
    case English = 'en';
    case Other = 'other';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @param  iterable<string>  $languages
     * @return list<string>
     */
    public static function ordered(iterable $languages): array
    {
        return array_values(array_intersect(self::values(), [...$languages]));
    }
}
