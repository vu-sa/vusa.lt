<?php

namespace App\Support\StudyPrograms;

use App\Enums\StudyLanguage;

final class StudyProgramLanguages
{
    /** @return array{string, list<string>|null, string|null} */
    public static function read(string $name): array
    {
        if (preg_match('/(\((?:[^()]++|(?1))*\))$/u', $name, $bracket, PREG_OFFSET_CAPTURE)
            && preg_match('/\bk\./iu', $bracket[1][0])) {
            $raw = substr($bracket[1][0], 1, -1);
            $languages = self::parse($raw);

            return [rtrim(substr($name, 0, $bracket[1][1])), $languages ?: null, $languages === [] ? $raw : null];
        }

        if (preg_match('/\s+((?:\pL+(?:\s+k\.)?\s*(?:\/|arba|ir|, )\s*)*\pL+\s+k\.)$/iu', $name, $suffix, PREG_OFFSET_CAPTURE)) {
            return [rtrim(substr($name, 0, $suffix[0][1])), self::parse($suffix[1][0]) ?: null, null];
        }

        return [$name, [StudyLanguage::Lithuanian->value], null];
    }

    /** @return list<string> Empty when any part is not a language, so a person decides */
    private static function parse(string $raw): array
    {
        $languages = [];
        foreach (preg_split('/\s*(?:\/|[,;]|\barba\b|\bir\b)\s*/iu', mb_strtolower($raw)) ?: [] as $part) {
            $part = preg_replace('/^.*:\s*/u', '', $part) ?? $part;
            if (! preg_match('/^(?:vykdoma\s+)?(\pL+ų)(?:\s+k\.)?$/uD', trim($part), $match)) {
                return [];
            }
            $languages[] = match ($match[1]) {
                'lietuvių' => StudyLanguage::Lithuanian->value,
                'anglų' => StudyLanguage::English->value,
                default => StudyLanguage::Other->value,
            };
        }

        return StudyLanguage::ordered($languages);
    }
}
