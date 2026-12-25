<?php

namespace App\Support\StudyPrograms;

final class StudyProgramName
{
    private const string GROUP = '/(?<![\pL\d])(\d+)(?:\s*ir\s*(\d+))?\s*gr\b\.?/iu';

    public static function normalize(string $name): string
    {
        $name = preg_replace('/\((?:vykdoma\s+)?(?:anglų|lietuvių)\s+k\.\)|\b(?:BA|MA)\b/iu', ' ', $name) ?? $name;
        $name = preg_replace(self::GROUP, ' ', $name) ?? $name;
        $name = trim(preg_replace('/[^\pL\pN]+/u', ' ', mb_strtolower($name)) ?? '');

        return preg_replace('/ (?:en|lt)$/', '', $name) ?? $name;
    }

    /** @return array{lt: string, en: string}|null */
    public static function groupNote(string $name): ?array
    {
        if (! preg_match(self::GROUP, $name, $match)) {
            return null;
        }

        return isset($match[2])
            ? ['lt' => "$match[1] ir $match[2] grupės", 'en' => "Groups $match[1] and $match[2]"]
            : ['lt' => "$match[1] grupė", 'en' => "Group $match[1]"];
    }
}
