<?php

namespace App\Support\StudyPrograms;

use App\Enums\DegreeEnum;
use App\Enums\StudyLanguage;

/** VU's bachelor's and integrated admission statistics: faculties and languages, but no state codes. */
final class AdmissionStatisticsText
{
    private const string COUNTS = '/^(.*?)\s*\b\d+ \d+ \d+ \d+$/uD';

    public static function parse(string $text, ?StudyProgramSource $registry): StudyProgramSource
    {
        $rows = self::rows($text);
        if ($rows === []) {
            throw new StudyProgramImportException(__('study_program_import.admission_empty'));
        }
        if ($registry === null) {
            throw new StudyProgramImportException(__('study_program_import.statistics_need_registry'));
        }

        $index = self::index($registry);
        $programs = [];
        $unmatched = [];
        $aliases = [];
        foreach ($rows as [$faculty, $printed]) {
            [$name, $languages, $note] = self::readRow($printed);
            [$official, $specialisation] = self::match($name, $faculty, $index);
            if ($official === null) {
                $unmatched[] = $printed;

                continue;
            }

            $code = $official->stateCode;
            if ($specialisation !== null) {
                $aliases[$name] = ['state_code' => $code, 'specialisation' => $specialisation];
            }
            $previous = $programs[$code] ?? null;
            if ($previous !== null) {
                $faculty = $previous->tenantAlias === $faculty ? $faculty : null;
                $note = $previous->languageNote ?? $note;
                $languages = $previous->languages === null || $languages === null
                    ? null
                    : StudyLanguage::ordered([...$previous->languages, ...$languages]);
            }
            $programs[$code] = new OfficialStudyProgram($code, $official->name, null, $official->degree, $faculty, languages: $languages, languageNote: $note);
        }

        return new StudyProgramSource($programs, unmatched: $unmatched, aliases: $aliases);
    }

    /** @return list<array{?string, string}> Faculty alias and the name as printed */
    private static function rows(string $text): array
    {
        $lines = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim(preg_replace('/\s+/u', ' ', $line) ?? '');
            if ($line !== '' && $line !== AdmissionListText::EMPTY_ROW) {
                $lines[] = $line;
            }
        }

        $rows = [];
        $faculty = null;
        $started = false;
        $position = 0;
        foreach ($lines as $offset => $line) {
            if ($offset < $position || ! preg_match(self::COUNTS, $line, $match)) {
                continue;
            }

            // Before the first faculty the lines above are the title, not a wrapped name.
            $above = $started ? array_slice($lines, $position, $offset - $position) : [];
            $below = [];
            foreach (array_slice($lines, $offset + 1, count($above)) as $next) {
                if (preg_match(self::COUNTS, $next)) {
                    break;
                }
                $below[] = $next;
            }
            $position = $offset + 1 + count($below);
            $name = trim(implode(' ', array_filter([...$above, $match[1], ...$below])));

            if (str_starts_with($name, 'Iš viso')) {
                break;
            }
            if ($name === '') {
                $faculty = null;
            } elseif (AdmissionListText::isFacultyName($name)) {
                $faculty = AdmissionListText::facultyAlias($name);
                $started = true;
            } elseif ($started) {
                $rows[] = [$faculty, $name];
            }
        }

        return $rows;
    }

    /** @return array{string, list<string>|null, string|null} */
    private static function readRow(string $name): array
    {
        $name = preg_replace('/,?\s*NL\s*\([DS]\)|\s*\(turintiems [^()]*\)|\s*(?:\((?:Kaune|Šiauliuose|Vilniuje)\)|\b(?:Kaune|Šiauliuose|Vilniuje)\b)/u', '', $name) ?? $name;
        $name = trim($name, ' ,');

        return StudyProgramLanguages::read($name);
    }

    /** @return array<string, list<OfficialStudyProgram>> */
    private static function index(StudyProgramSource $registry): array
    {
        $index = [];
        foreach ($registry->programs as $program) {
            if ($program->deregisteredOn === null && in_array($program->degree, [DegreeEnum::BA, DegreeEnum::INTEGRATED_STUDIES], true)) {
                $index[StudyProgramName::normalize($program->name)][] = $program;
            }
        }

        return $index;
    }

    /**
     * Specialisations share their programme's code, so the name is tried whole and then without them.
     *
     * @param  array<string, list<OfficialStudyProgram>>  $index
     * @return array{OfficialStudyProgram|null, string|null}
     */
    private static function match(string $name, ?string $faculty, array $index): array
    {
        $attempts = [
            $name,
            preg_replace('/\s*\([^()]*\)/u', '', $name),
            preg_split('/\s*[(:]/u', $name, 2)[0] ?? '',
            preg_replace('/^.*\//u', '', $name),
        ];

        foreach ($attempts as $offset => $attempt) {
            $candidates = $index[StudyProgramName::normalize((string) $attempt)] ?? [];
            $own = array_values(array_filter($candidates, fn (OfficialStudyProgram $program): bool => in_array($faculty, ['sa', 'vm'], true)
                ? $program->tenantAlias === $faculty
                : $program->tenantAlias === null));
            $candidates = $own ?: $candidates;

            if ($candidates !== []) {
                if (count($candidates) !== 1) {
                    return [null, null];
                }

                $specialisation = match ($offset) {
                    1 => preg_match('/\(([^()]+)\)/u', $name, $match) ? $match[1] : null,
                    2 => trim(substr($name, strlen((string) $attempt)), ' ():'),
                    default => null,
                };

                return [$candidates[0], $specialisation ?: null];
            }
        }

        return [null, null];
    }
}
