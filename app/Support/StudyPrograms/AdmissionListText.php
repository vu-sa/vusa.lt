<?php

namespace App\Support\StudyPrograms;

use App\Enums\DegreeEnum;
use App\Enums\StudyLanguage;

final class AdmissionListText
{
    private const array FACULTIES = [
        'CHEMIJOS IR GEOMOKSLŲ FAKULTETAS' => 'chgf',
        'EKONOMIKOS IR VERSLO ADMINISTRAVIMO FAKULTETAS' => 'evaf',
        'FIZIKOS FAKULTETAS' => 'ff',
        'FILOLOGIJOS FAKULTETAS' => 'filf',
        'FILOSOFIJOS FAKULTETAS' => 'fsf',
        'GYVYBĖS MOKSLŲ CENTRAS' => 'gmc',
        'ISTORIJOS FAKULTETAS' => 'if',
        'KOMUNIKACIJOS FAKULTETAS' => 'kf',
        'KAUNO FAKULTETAS' => 'knf',
        'MEDICINOS FAKULTETAS' => 'mf',
        'MATEMATIKOS IR INFORMATIKOS FAKULTETAS' => 'mif',
        'ŠIAULIŲ AKADEMIJA' => 'sa',
        'TEISĖS FAKULTETAS' => 'tf',
        'TARPTAUTINIŲ SANTYKIŲ IR POLITIKOS MOKSLŲ INSTITUTAS' => 'tspmi',
        'VERSLO MOKYKLA' => 'vm',
    ];

    /** The browser's PDF reader writes this for a blank row, where VU left a faculty heading empty. */
    public const string EMPTY_ROW = '---';

    private const string UNKNOWN_FACULTY = '';

    public static function parse(string $text): StudyProgramSource
    {
        $programs = [];
        $faculty = null;
        $block = [];
        foreach (preg_split('/(\f)|\r\n|[\r\n]/', $text, flags: PREG_SPLIT_DELIM_CAPTURE) ?: [] as $rawLine) {
            if ($rawLine === "\f") {
                self::readBlock($block, $faculty, $programs);
                $block = [];

                continue;
            }
            $line = trim(preg_replace('/\s+/u', ' ', $rawLine) ?? '');
            if ($line === '') {
                continue;
            }

            $heading = mb_strtoupper($line) === $line && self::isFacultyName($line);
            if ($heading || $line === self::EMPTY_ROW || self::isPageFurniture($line)) {
                self::readBlock($block, $faculty, $programs);
                $block = [];

                if ($heading) {
                    $faculty = self::facultyAlias($line);
                } elseif ($line === self::EMPTY_ROW && $faculty !== null) {
                    $faculty = self::UNKNOWN_FACULTY;
                }

                continue;
            }

            $block[] = $line;
        }
        self::readBlock($block, $faculty, $programs);

        if ($programs === []) {
            throw new StudyProgramImportException(__('study_program_import.admission_empty'));
        }

        return new StudyProgramSource($programs);
    }

    public static function isFacultyName(string $line): bool
    {
        return (bool) preg_match('/\b(?:FAKULTETAS|INSTITUTAS|CENTRAS|AKADEMIJA|MOKYKLA)$/u', mb_strtoupper($line));
    }

    public static function facultyAlias(string $heading): string
    {
        return self::FACULTIES[mb_strtoupper($heading)] ?? throw new StudyProgramImportException(
            __('study_program_import.unknown_faculty', ['heading' => $heading]),
        );
    }

    private static function isPageFurniture(string $line): bool
    {
        return (bool) preg_match('/^\d{1,3}(?:\s*\/\s*\d{1,3})?$/D', $line) || (bool) preg_match(
            '/^(?:VILNIAUS UNIVERSITETO |STUDIJŲ PROGRAMOS[, ]|\((?:PAGRINDINIO|PAPILDOMO) |(?:PIRMOSIOS|ANTROSIOS|VIENTISOSIOS|PROFESINĖS).*STUDIJŲ PROGRAMOS|Eil\. |nr\. +kodas|Fin\. pob\.|\(tvarkaraš|tis[²2]?\s*[–-]|(?:[12¹²]\s+)?(?:Studijų forma|Studijų tvarkaraštis)\s*[-–:])/u',
            $line,
        ) || in_array($line, ['Studijų', 'Studijų programa', 'forma1', 'forma¹', 'VF VNF', 'VF', 'VNF'], true);
    }

    /**
     * @param  list<string>  $lines
     * @param  array<string, OfficialStudyProgram>  $programs
     */
    private static function readBlock(array $lines, ?string $faculty, array &$programs): void
    {
        if ($faculty === null) {
            return;
        }

        $anchors = [];
        foreach ($lines as $offset => $line) {
            if (preg_match('/^(?:\d+\.?\s+)?('.OfficialStudyProgram::CODE_BODY.')(?:\s+(.*))?$/D', $line, $match)) {
                $anchors[$offset] = [$match[1], self::stripColumns($match[2] ?? '')];
            }
        }

        $position = 0;
        foreach ($anchors as $offset => [$code, $middle]) {
            $above = array_slice($lines, $position, $offset - $position);
            // The PDF centres the code on the name cell, so each fragment above has one below.
            $below = [];
            for ($next = $offset + 1; count($below) < count($above) && isset($lines[$next]) && ! isset($anchors[$next]); $next++) {
                $below[] = $lines[$next];
            }
            $position = $offset + 1 + count($below);
            $name = trim(implode(' ', array_filter([...$above, $middle, ...$below])));
            if ($name !== '') {
                self::addRow($programs, $code, $faculty, $name);
            }
        }
    }

    private static function stripColumns(string $name): string
    {
        return trim(preg_replace('/(?:^|\s)(?:(?:NL|I)\s*\([DS]\)(?:\s+(?:VF|VNF))*|(?:VF|VNF)(?:\s+(?:VF|VNF))*)$/u', '', $name) ?? $name);
    }

    /** @param array<string, OfficialStudyProgram> $programs */
    private static function addRow(array &$programs, string $code, string $faculty, string $name): void
    {
        $name = trim(preg_replace('/[ ,]+\((?:Vilniuje|Šiauliuose|Kaune)\)(?=\s|$)/u', '', $name) ?? $name);
        [$name, $languages, $note] = StudyProgramLanguages::read($name);
        $tenantAlias = $faculty === self::UNKNOWN_FACULTY ? null : $faculty;
        $previous = $programs[$code] ?? null;
        if ($previous !== null) {
            $tenantAlias ??= $previous->tenantAlias;
            if ($previous->tenantAlias !== null && $previous->tenantAlias !== $tenantAlias) {
                throw new StudyProgramImportException(__('study_program_import.duplicate_faculty', ['code' => $code]));
            }

            $name = self::commonName($previous->name, $name);
            $note = $previous->languageNote ?? $note;
            $languages = $previous->languages === null || $languages === null
                ? null
                : StudyLanguage::ordered([...$previous->languages, ...$languages]);
        }

        $degree = preg_match(OfficialStudyProgram::MINOR_CODE_PATTERN, $code) === 1
            ? DegreeEnum::MINOR_STUDIES
            : match (substr($code, 0, 3)) {
                '612', '618' => DegreeEnum::BA,
                '621', '628' => DegreeEnum::MA,
                '601' => DegreeEnum::INTEGRATED_STUDIES,
                '631' => DegreeEnum::PROFESSIONAL_PEDAGOGY,
                default => null,
            };
        $programs[$code] = new OfficialStudyProgram($code, $name, null, $degree, $tenantAlias, languages: $languages, languageNote: $note);
    }

    private static function commonName(string $first, string $second): string
    {
        if ($first === $second) {
            return $first;
        }

        $common = array_intersect(self::nameVariants($first), self::nameVariants($second));

        return reset($common) ?: $first;
    }

    /** @return list<string> */
    private static function nameVariants(string $name): array
    {
        $variants = [$name];
        while (true) {
            $shorter = preg_replace('/(\((?:[^()]++|(?1))*\))(*SKIP)(*F)|(?:,\s*specializacij|:).*$/iu', '', $name, 1) ?? $name;
            if ($shorter === $name) {
                $shorter = preg_replace('/\s+(\((?:[^()]++|(?1))*\))(?:,.*)?$/u', '', $name, 1) ?? $name;
            }
            $shorter = trim($shorter);
            if ($shorter === $name || $shorter === '') {
                return $variants;
            }
            $variants[] = $name = $shorter;
        }
    }
}
