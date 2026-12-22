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
     * Curators mentor in these; only a programme can be taught in another language.
     *
     * @return list<self>
     */
    public static function mentoring(): array
    {
        return [self::Lithuanian, self::English];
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
