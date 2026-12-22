<?php

namespace App\Support\StudyPrograms;

use App\Enums\DegreeEnum;
use App\Enums\StudyLanguage;

final class StudyProgramSplitter
{
    /**
     * @param  array<string, array<string, OfficialStudyProgram>>  $nameIndex
     * @param  array<string, array{state_code: string, specialisation: string}>  $aliases
     * @param  array<string, OfficialStudyProgram>  $official
     * @return array{state_codes: list<string>, degrees: list<string>, unrecognised: list<string>, specialisations: array<string, list<string>>}|null
     */
    public static function split(string $name, ?string $tenant, array $nameIndex, array $aliases, array $official, ?DegreeEnum $storedDegree = null): ?array
    {
        $parts = array_values(array_filter(array_map(self::trimPart(...), preg_split(
            '/(\((?:[^()]++|(?1))*\)|(?:,,|„|")[^"“”]*["“”]|,,)(*SKIP)(*F)|[;\/|,]/u',
            $name,
        ) ?: []), fn (string $part): bool => $part !== ''));
        $codes = [];
        $degrees = [];
        $unrecognised = [];
        $specialisations = [];
        foreach ($parts as $part) {
            $degree = self::level($part);
            if ($degree !== null) {
                $degrees[] = $degree->value;

                continue;
            }

            [$candidates, $specialisation, $effectiveDegree] = self::candidates($part, $tenant, $nameIndex, $aliases, $official, $storedDegree);
            if (count($candidates) !== 1) {
                $unrecognised[] = $part;

                continue;
            }

            $program = reset($candidates);
            $codes[] = $program->stateCode;
            if ($specialisation !== null) {
                $specialisations[$program->stateCode][] = $specialisation;
            }
            if ($effectiveDegree === null && ! in_array($program->degree, [DegreeEnum::BA, DegreeEnum::INTEGRATED_STUDIES], true)) {
                $unrecognised[] = $part;
            }
        }

        if (count($parts) < 2 && $codes === [] && $degrees === []) {
            return null;
        }

        return [
            'state_codes' => array_values(array_unique($codes)),
            'degrees' => array_values(array_unique($degrees)),
            'unrecognised' => $unrecognised,
            'specialisations' => $specialisations,
        ];
    }

    private static function trimPart(string $part): string
    {
        return preg_replace('/^[\s.,„“”"\x27]+|[\s.,„“”"\x27]+$/u', '', $part) ?? $part;
    }

    private static function level(string $part): ?DegreeEnum
    {
        return match (true) {
            (bool) preg_match('/^(?:magistrantai|magistrai(?:\s+[\pL\d]{1,5})?|magistrantūros studijos|magistro studijos|magistro studijų programos|magistrantų kurator(?:ė|ius))$/iuD', $part) => DegreeEnum::MA,
            (bool) preg_match('/^(?:bakalaurantai|bakalauro studentai|bakalaurai(?:\s+[\pL\d]{1,5})?|bakalauro studijos|bakalauro studijų programos|(?:bakalaurantų|bakalaurų|bakalauro) kurator(?:ė|ius))$/iuD', $part) => DegreeEnum::BA,
            default => null,
        };
    }

    /**
     * @param  array<string, array<string, OfficialStudyProgram>>  $nameIndex
     * @param  array<string, array{state_code: string, specialisation: string}>  $aliases
     * @param  array<string, OfficialStudyProgram>  $official
     * @return array{array<string, OfficialStudyProgram>, string|null, DegreeEnum|null}
     */
    private static function candidates(string $part, ?string $tenant, array $nameIndex, array $aliases, array $official, ?DegreeEnum $storedDegree = null): array
    {
        $markers = self::readMarkers($part);
        if ($markers === null) {
            return [[], null, null];
        }

        [$part, $markedDegree, $language] = $markers;
        $knownStoredDegree = $storedDegree !== null && ! in_array($storedDegree, [DegreeEnum::BA, DegreeEnum::OTHER], true)
            ? $storedDegree
            : null;
        $degree = $markedDegree ?? $knownStoredDegree;
        $name = StudyProgramName::normalize($part);
        $eligible = static fn (OfficialStudyProgram $program): bool => $program->deregisteredOn === null
            && ($tenant === null || $program->tenantAlias === null || $program->tenantAlias === $tenant)
            && ($degree === null || $program->degree === $degree);

        $candidates = array_filter($nameIndex[$name] ?? [], $eligible);
        $specialisation = null;
        if ($candidates === [] && isset($aliases[$name])) {
            $alias = $aliases[$name];
            $candidate = $official[$alias['state_code']] ?? null;
            if ($candidate !== null && $eligible($candidate)) {
                $candidates = [$candidate->stateCode => $candidate];
                $specialisation = $alias['specialisation'];
            }
        }
        if ($candidates === [] && preg_match('/^(.*?)\s*\(([^()]*)\)\s*$/uD', $part, $bracket)) {
            $candidates = array_filter($nameIndex[StudyProgramName::normalize($bracket[1])] ?? [], $eligible);
            $specialisation = trim($bracket[2]) ?: null;
        }

        return [self::preferCandidates($candidates, $degree, $language), $specialisation, $degree];
    }

    /** @return array{string, DegreeEnum|null, StudyLanguage|null}|null */
    private static function readMarkers(string $part): ?array
    {
        $degree = null;
        if (preg_match('/^(magistro|bakalauro) studijų programa\s*(?:,,|„|")\s*(.+)$/iuD', $part, $quoted)) {
            $degree = mb_strtolower($quoted[1]) === 'magistro' ? DegreeEnum::MA : DegreeEnum::BA;
            $part = self::trimPart($quoted[2]);
        }

        preg_match_all('/\b(BA|MA)\b/i', $part, $markers);
        $levels = array_unique(array_map(strtoupper(...), $markers[1]));
        if (count($levels) > 1) {
            return null;
        }
        $degree ??= isset($levels[0]) ? DegreeEnum::from($levels[0]) : null;

        preg_match('/(?:\(|\s)(LT|EN)\)?$/iD', $part, $languageMark);
        $language = isset($languageMark[1]) ? StudyLanguage::tryFrom(strtolower($languageMark[1])) : null;
        $part = preg_replace('/\((?:\s*\b(?:BA|MA|LT|EN)\b\s*[,\/|;]?)+\)/iu', '', $part) ?? $part;

        return [$part, $degree, $language];
    }

    /**
     * @param  array<string, OfficialStudyProgram>  $candidates
     * @return array<string, OfficialStudyProgram>
     */
    private static function preferCandidates(array $candidates, ?DegreeEnum $degree, ?StudyLanguage $language): array
    {
        if ($language !== null && count($candidates) > 1) {
            $matchingLanguage = array_filter($candidates, fn (OfficialStudyProgram $program): bool => in_array($language->value, $program->languages ?? [], true));
            $candidates = $matchingLanguage ?: $candidates;
        }
        if ($degree === null) {
            $undergraduate = array_filter($candidates, fn (OfficialStudyProgram $program): bool => in_array($program->degree, [DegreeEnum::BA, DegreeEnum::INTEGRATED_STUDIES], true));
            $unmarkedMaster = count($candidates) === 1 && reset($candidates)->degree === DegreeEnum::MA;
            $candidates = $undergraduate ?: ($unmarkedMaster ? $candidates : []);
        }

        return $candidates;
    }
}
