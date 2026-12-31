<?php

namespace App\Actions\StudyPrograms;

use App\Enums\DegreeEnum;
use App\Enums\StudyLanguage;
use App\Models\StudyProgram;
use App\Support\StudyPrograms\OfficialStudyProgram;
use App\Support\StudyPrograms\StudyProgramCatalogue;
use App\Support\StudyPrograms\StudyProgramChange;
use App\Support\StudyPrograms\StudyProgramComparison;
use App\Support\StudyPrograms\StudyProgramName;
use App\Support\StudyPrograms\StudyProgramSource;
use App\Support\StudyPrograms\StudyProgramSplitter;

final class BuildStudyProgramChanges
{
    public static function execute(?StudyProgramSource $registry, ?StudyProgramSource $admission, StudyProgramCatalogue $catalogue): StudyProgramComparison
    {
        $official = self::official($registry, $admission);
        $nameIndex = self::nameIndex($official, $admission);
        [$coded, $matches, $undecided, $deregistered, $notListed] = self::matchCatalogue($official, $nameIndex, $admission, $catalogue);
        [$combined, $parts] = self::splitUnmatched($undecided, $official, $nameIndex, $admission, $catalogue);

        // Without a faculty to compare, namesakes from two units may be different programmes.
        foreach ($matches as $code => $rows) {
            if (count(array_unique(array_map(fn (StudyProgram $row): int => $row->tenant_id, $rows))) > 1) {
                foreach ($rows as $row) {
                    if ($row->state_code === null && $row->archived_at === null) {
                        $undecided[$row->id] = [$code];
                    }
                }
                $matches[$code] = array_values(array_filter($rows, fn (StudyProgram $row): bool => $row->state_code !== null));
            }
        }

        $new = [];
        $changed = [];
        $linked = [];
        $unchanged = 0;
        foreach ($official as $code => $entry) {
            $rows = self::sortMatches($matches[$code] ?? []);
            $target = $rows[0] ?? null;
            $listed = isset($admission->programs[$code]);

            if ($entry->deregisteredOn !== null && ! $listed) {
                if ($target !== null && $target->archived_at === null) {
                    self::addRetirement($deregistered, $entry, $target);
                }

                continue;
            }

            if ($target === null) {
                if ($listed) {
                    $restore = $coded[$code] ?? null;
                    $new[$code] = self::item($entry, $restore ? [$restore] : [], $registry, $admission, $catalogue, $restore !== null);
                }

                continue;
            }

            $item = self::item($entry, $rows, $registry, $admission, $catalogue);
            if ($target->state_code === null || count($rows) > 1) {
                $linked[$code] = $item;
            } elseif ($item->changes !== []) {
                $changed[$code] = $item;
            } else {
                $unchanged++;
            }
        }

        return new StudyProgramComparison(
            self::fingerprint($registry, $admission, $catalogue),
            $official, $undecided, $new, $changed, $linked, $deregistered, $notListed, $unchanged, $combined, $parts,
        );
    }

    /**
     * @param  array<string, OfficialStudyProgram>  $official
     * @return array<string, array<string, OfficialStudyProgram>>
     */
    private static function nameIndex(array $official, ?StudyProgramSource $admission): array
    {
        $nameIndex = [];
        foreach ($official as $code => $program) {
            foreach (self::names([$program->name, $program->nameEn, $admission->programs[$code]->name ?? null]) as $name) {
                $nameIndex[$name][$code] = $program;
            }
        }

        return $nameIndex;
    }

    /**
     * @param  array<string, list<string>>  $undecided
     * @param  array<string, OfficialStudyProgram>  $official
     * @param  array<string, array<string, OfficialStudyProgram>>  $nameIndex
     * @return array{array<string, array{state_codes: list<string>, degrees: list<string>, unrecognised: list<string>, specialisations: array<string, list<string>>}>, array<string, array{state_codes: list<string>, degrees: list<string>, unrecognised: list<string>, specialisations: array<string, list<string>>}>}
     */
    private static function splitUnmatched(array &$undecided, array $official, array $nameIndex, ?StudyProgramSource $admission, StudyProgramCatalogue $catalogue): array
    {
        $aliases = [];
        foreach ($admission->aliases ?? [] as $name => $alias) {
            $aliases[StudyProgramName::normalize($name)] = $alias;
        }
        $tenantAliases = $catalogue->tenants->pluck('alias', 'id');
        $combined = [];
        $parts = [];
        foreach ($undecided as $id => $candidates) {
            if ($candidates !== []) {
                continue;
            }

            $program = $catalogue->programs->get($id);
            $names = $program->getTranslations('name');
            $split = StudyProgramSplitter::split(
                (string) ($names['lt'] ?? $names['en'] ?? ''),
                $tenantAliases->get($program->tenant_id),
                $nameIndex,
                $aliases,
                $official,
                DegreeEnum::tryFrom((string) $program->degree),
            );
            if ($split === null) {
                continue;
            }

            if ($split['unrecognised'] === []) {
                $combined['split:'.$id] = $split;
                unset($undecided[$id]);
            } else {
                $parts[$id] = $split;
            }
        }

        return [$combined, $parts];
    }

    /**
     * @param  array<string, OfficialStudyProgram>  $official
     * @param  array<string, array<string, OfficialStudyProgram>>  $nameIndex
     * @return array{array<string, StudyProgram>, array<string, list<StudyProgram>>, array<string, list<string>>, array<string, StudyProgramChange>, list<string>}
     */
    private static function matchCatalogue(array $official, array $nameIndex, ?StudyProgramSource $admission, StudyProgramCatalogue $catalogue): array
    {
        $tenantAliases = $catalogue->tenants->pluck('alias', 'id');
        $coded = $catalogue->programs->whereNotNull('state_code')->keyBy('state_code')->all();
        $matches = [];
        $undecided = [];
        $deregistered = [];
        $notListed = [];
        foreach ($catalogue->programs->sortKeys()->reject(fn (StudyProgram $program) => $program->trashed()) as $program) {
            $code = $program->state_code;
            if ($code !== null) {
                if (isset($official[$code])) {
                    $matches[$code][] = $program;
                }
                if ($admission !== null && $program->archived_at === null && ! isset($admission->programs[$code])
                    && ($official[$code]->deregisteredOn ?? null) === null) {
                    $notListed[] = $program->id;
                }

                continue;
            }

            $tenant = $tenantAliases->get($program->tenant_id);
            [$candidates, $ambiguousLevel] = self::candidates($program, $nameIndex, $tenant);
            if (count($candidates) !== 1 || $ambiguousLevel) {
                if ($program->archived_at === null) {
                    $undecided[$program->id] = array_map(fn (OfficialStudyProgram $candidate) => $candidate->stateCode, $candidates);
                }

                continue;
            }

            $match = $candidates[0];
            if ($match->deregisteredOn !== null && ! isset($admission->programs[$match->stateCode])) {
                if ($program->archived_at === null) {
                    self::addRetirement($deregistered, $match, $program);
                }

                continue;
            }
            $matches[$match->stateCode][] = $program;
        }

        return [$coded, $matches, $undecided, $deregistered, $notListed];
    }

    /** @return array<string, OfficialStudyProgram> */
    private static function official(?StudyProgramSource $registry, ?StudyProgramSource $admission): array
    {
        $codes = array_keys(($registry->programs ?? []) + ($admission->programs ?? []));
        sort($codes);
        $official = [];
        foreach ($codes as $code) {
            $registered = $registry->programs[$code] ?? null;
            $listed = $admission->programs[$code] ?? null;
            $official[$code] = new OfficialStudyProgram(
                $code, $registered->name ?? $listed->name, $registered->nameEn ?? null,
                $registered->degree ?? $listed?->degree, $listed->tenantAlias ?? $registered?->tenantAlias,
                $registered?->deregisteredOn, $listed?->languages, $listed?->languageNote,
            );
        }

        return $official;
    }

    /**
     * @param  array<string, array<string, OfficialStudyProgram>>  $nameIndex
     * @return array{list<OfficialStudyProgram>, bool}
     */
    private static function candidates(StudyProgram $program, array $nameIndex, ?string $tenant): array
    {
        $translations = $program->getTranslations('name');
        preg_match_all('/\b(BA|MA)\b/i', implode(' ', $translations), $markers);
        $levels = array_values(array_unique(array_map(strtoupper(...), $markers[1])));
        $level = $levels[0] ?? ($program->degree === 'BA' ? null : $program->degree);
        $candidates = [];
        foreach (self::names($translations) as $name) {
            foreach ($nameIndex[$name] ?? [] as $code => $entry) {
                if ($tenant !== null && $entry->tenantAlias !== null && $entry->tenantAlias !== $tenant) {
                    continue;
                }
                if (count($levels) < 2 && $level !== null && $entry->degree?->value !== $level) {
                    continue;
                }
                $candidates[$code] = $entry;
            }
        }

        $active = array_filter($candidates, fn (OfficialStudyProgram $candidate): bool => $candidate->deregisteredOn === null);
        $candidates = $active ?: $candidates;

        usort($candidates, fn (OfficialStudyProgram $a, OfficialStudyProgram $b): int => [
            $a->degree?->value !== $program->degree, $a->stateCode,
        ] <=> [$b->degree?->value !== $program->degree, $b->stateCode]);

        // Nearly every row says BA, so an unmarked one says nothing about being a master's programme.
        $unprovenLevel = $levels === [] && $program->degree === DegreeEnum::BA->value
            && in_array($candidates[0]->degree ?? null, [DegreeEnum::MA, DegreeEnum::PROFESSIONAL_PEDAGOGY, DegreeEnum::MINOR_STUDIES], true);

        return [$candidates, count($levels) > 1 || $unprovenLevel];
    }

    /**
     * @param  array<array-key, string|null>  $names
     * @return list<string>
     */
    private static function names(array $names): array
    {
        return array_values(array_unique(array_filter(array_map(StudyProgramName::normalize(...), array_filter($names)))));
    }

    /**
     * @param  list<StudyProgram>  $rows
     * @return list<StudyProgram>
     */
    public static function sortMatches(array $rows): array
    {
        usort($rows, fn (StudyProgram $a, StudyProgram $b): int => [
            $a->state_code === null, -(int) $a->getAttribute('terms_count'), $a->id,
        ] <=> [$b->state_code === null, -(int) $b->getAttribute('terms_count'), $b->id]);

        return $rows;
    }

    /** @param array<string, StudyProgramChange> $items */
    private static function addRetirement(array &$items, OfficialStudyProgram $official, StudyProgram $program): void
    {
        $key = 'retire:'.$program->id;
        $items[$key] = new StudyProgramChange($key, $official, [$program->id], [
            ['field' => 'offered', 'from' => 'true', 'to' => 'false'],
        ]);
    }

    /** @param list<StudyProgram> $rows */
    public static function item(OfficialStudyProgram $entry, array $rows, ?StudyProgramSource $registry, ?StudyProgramSource $admission, StudyProgramCatalogue $catalogue, bool $restores = false): StudyProgramChange
    {
        $target = $rows[0] ?? null;
        $changes = [];
        if ($target !== null) {
            $translations = $target->getTranslations('name');
            $oldLanguages = $target->languages?->map(fn (StudyLanguage $language) => $language->value)->implode(',');
            $tenant = $catalogue->tenants->get($entry->tenantAlias);
            $differences = [
                'state_code' => [$target->state_code, $entry->stateCode],
                'name_lt' => [$translations['lt'] ?? null, $target->state_code === null || isset($registry->programs[$entry->stateCode]) ? $entry->name : null],
                'name_en' => [$translations['en'] ?? null, $entry->nameEn],
                'degree' => [$target->degree, $entry->degree?->value],
                'tenant' => [$catalogue->tenants->firstWhere('id', $target->tenant_id)?->shortname, $tenant !== null && $tenant->id !== $target->tenant_id ? $tenant->shortname : null],
                'languages' => [$oldLanguages, $entry->languages === null ? null : implode(',', StudyLanguage::ordered($entry->languages))],
                'offered' => [$target->archived_at === null ? 'true' : 'false', isset($admission->programs[$entry->stateCode]) || array_any($rows, fn (StudyProgram $row): bool => $row->archived_at === null) ? 'true' : null],
            ];

            foreach ($differences as $field => [$from, $to]) {
                if ($to !== null && ($from !== $to || $field === 'tenant')) {
                    $changes[] = ['field' => $field, 'from' => $from, 'to' => $to];
                }
            }
        }

        return new StudyProgramChange($entry->stateCode, $entry, array_map(fn (StudyProgram $program) => $program->id, $rows), $changes, $restores);
    }

    private static function fingerprint(?StudyProgramSource $registry, ?StudyProgramSource $admission, StudyProgramCatalogue $catalogue): string
    {
        $rows = [];
        foreach ($catalogue->programs->sortKeys() as $program) {
            $translations = $program->getTranslations('name');
            ksort($translations);
            $rows[] = [
                $program->id, $program->state_code, $translations, $program->degree, $program->tenant_id,
                $program->languages, $program->getRawOriginal('deleted_at'), $program->getRawOriginal('archived_at'),
                (int) $program->getAttribute('terms_count'), (int) $program->getAttribute('current_terms_count'),
            ];
        }

        $tenants = $catalogue->tenants->sortKeys()->map(fn ($tenant) => [$tenant->id, $tenant->shortname])->all();

        return hash('sha256', json_encode([$rows, $tenants, $registry?->toArray(), $admission?->toArray()], JSON_THROW_ON_ERROR));
    }
}
