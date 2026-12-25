<?php

namespace App\Services\StudyPrograms;

use App\Actions\StudyPrograms\BuildStudyProgramChanges;
use App\Enums\TenantType;
use App\Models\StudyProgram;
use App\Support\StudyPrograms\StudyProgramCatalogue;
use App\Support\StudyPrograms\StudyProgramChange;
use App\Support\StudyPrograms\StudyProgramSource;

final class StudyProgramImportPresenter
{
    /**
     * @return array{preview: array{
     *     fingerprint: string,
     *     sources: array{registry: array{count: int, latest_change: string|null}|null, admission: array{count: int, unmatched: list<string>}|null},
     *     undecided: list<array{id: string, name: string, degree: string, tenant: string|null, terms_count: int, current_terms_count: int, candidates: list<string>, parts: array{state_codes: list<string>, degrees: list<string>, unrecognised: list<string>}}>,
     *     combined: list<array{key: string, id: string, name: string, tenant: string|null, terms_count: int, current_terms_count: int, state_codes: list<string>, degrees: list<string>}>,
     *     new: list<array{
     *         key: string, state_code: string, name: string, name_en: string|null, degree: string|null, tenant: string|null,
     *         languages: list<string>|null, language_note: string|null, restores: bool, deregistered_on: string|null,
     *         changes: list<array{field: 'state_code'|'name_lt'|'name_en'|'degree'|'tenant'|'languages'|'offered', from: string|null, to: string|null}>,
     *         programs: list<array{id: string, name: string, degree: string, tenant: string|null, terms_count: int, kept: bool}>
     *     }>,
     *     changed: list<array{
     *         key: string, state_code: string, name: string, name_en: string|null, degree: string|null, tenant: string|null,
     *         languages: list<string>|null, language_note: string|null, restores: bool, deregistered_on: string|null,
     *         changes: list<array{field: 'state_code'|'name_lt'|'name_en'|'degree'|'tenant'|'languages'|'offered', from: string|null, to: string|null}>,
     *         programs: list<array{id: string, name: string, degree: string, tenant: string|null, terms_count: int, kept: bool}>
     *     }>,
     *     linked: list<array{
     *         key: string, state_code: string, name: string, name_en: string|null, degree: string|null, tenant: string|null,
     *         languages: list<string>|null, language_note: string|null, restores: bool, deregistered_on: string|null,
     *         changes: list<array{field: 'state_code'|'name_lt'|'name_en'|'degree'|'tenant'|'languages'|'offered', from: string|null, to: string|null}>,
     *         programs: list<array{id: string, name: string, degree: string, tenant: string|null, terms_count: int, kept: bool}>
     *     }>,
     *     deregistered: list<array{
     *         key: string, state_code: string, name: string, name_en: string|null, degree: string|null, tenant: string|null,
     *         languages: list<string>|null, language_note: string|null, restores: bool, deregistered_on: string|null,
     *         changes: list<array{field: 'state_code'|'name_lt'|'name_en'|'degree'|'tenant'|'languages'|'offered', from: string|null, to: string|null}>,
     *         programs: list<array{id: string, name: string, degree: string, tenant: string|null, terms_count: int, kept: bool}>
     *     }>,
     *     not_listed: list<array{id: string, state_code: string, name: string, degree: string, tenant: string|null}>,
     *     unchanged_count: int,
     *     official: list<array{state_code: string, name: string, degree: string|null, tenant: string|null}>,
     *     tenants: list<array{id: int, name: string}>
     * }|null}
     */
    public static function forShow(?StudyProgramSource $registry, ?StudyProgramSource $admission): array
    {
        if ($registry === null && $admission === null) {
            return ['preview' => null];
        }

        $catalogue = StudyProgramQueries::load();
        $comparison = BuildStudyProgramChanges::execute($registry, $admission, $catalogue);
        $undecided = [];
        foreach ($comparison->undecided as $id => $candidates) {
            $program = $catalogue->programs->get($id);
            $undecided[] = [
                'id' => $program->id,
                'name' => $program->name,
                'degree' => $program->degree,
                'tenant' => self::tenant($catalogue, $program),
                'terms_count' => (int) $program->getAttribute('terms_count'),
                'current_terms_count' => (int) $program->getAttribute('current_terms_count'),
                'candidates' => $candidates,
                'parts' => [
                    'state_codes' => $comparison->parts[$id]['state_codes'] ?? [],
                    'degrees' => $comparison->parts[$id]['degrees'] ?? [],
                    'unrecognised' => $comparison->parts[$id]['unrecognised'] ?? [],
                ],
            ];
        }

        // Whoever is reviewing decides first what affects people in office now.
        usort($undecided, fn (array $a, array $b): int => [$b['current_terms_count'], $b['terms_count'], $a['name']] <=> [$a['current_terms_count'], $a['terms_count'], $b['name']]);

        $combined = [];
        foreach ($comparison->combined as $key => $parts) {
            $id = substr($key, strlen('split:'));
            $program = $catalogue->programs->get($id);
            $combined[] = [
                'key' => $key,
                'id' => $id,
                'name' => (string) $program->name,
                'tenant' => self::tenant($catalogue, $program),
                'terms_count' => (int) $program->getAttribute('terms_count'),
                'current_terms_count' => (int) $program->getAttribute('current_terms_count'),
                'state_codes' => $parts['state_codes'],
                'degrees' => $parts['degrees'],
            ];
        }

        $notListed = [];
        foreach ($comparison->notListed as $id) {
            $program = $catalogue->programs->get($id);
            $notListed[] = [
                'id' => $program->id,
                'state_code' => (string) $program->state_code,
                'name' => $program->name,
                'degree' => $program->degree,
                'tenant' => self::tenant($catalogue, $program),
            ];
        }

        $official = [];
        foreach ($comparison->official as $entry) {
            if ($entry->deregisteredOn === null) {
                $official[] = [
                    'state_code' => $entry->stateCode,
                    'name' => $entry->name,
                    'degree' => $entry->degree?->value,
                    'tenant' => $catalogue->tenants->get($entry->tenantAlias)?->shortname,
                ];
            }
        }

        $tenants = [];
        foreach ($catalogue->tenants->where('type', TenantType::Padalinys)->sortBy('shortname') as $tenant) {
            $tenants[] = ['id' => $tenant->id, 'name' => $tenant->shortname];
        }

        return ['preview' => [
            'fingerprint' => $comparison->fingerprint,
            'sources' => [
                'registry' => $registry === null ? null : ['count' => count($registry->programs), 'latest_change' => $registry->latestChange],
                'admission' => $admission === null ? null : ['count' => count($admission->programs), 'unmatched' => $admission->unmatched],
            ],
            'undecided' => $undecided,
            'combined' => $combined,
            'new' => self::items($comparison->new, $catalogue),
            'changed' => self::items($comparison->changed, $catalogue),
            'linked' => self::items($comparison->linked, $catalogue),
            'deregistered' => self::items($comparison->deregistered, $catalogue),
            'not_listed' => $notListed,
            'unchanged_count' => $comparison->unchangedCount,
            'official' => $official,
            'tenants' => $tenants,
        ]];
    }

    /**
     * @param  array<string, StudyProgramChange>  $items
     * @return list<array{key: string, state_code: string, name: string, name_en: string|null, degree: string|null, tenant: string|null, languages: list<string>|null, language_note: string|null, restores: bool, deregistered_on: string|null, changes: list<array{field: 'state_code'|'name_lt'|'name_en'|'degree'|'tenant'|'languages'|'offered', from: string|null, to: string|null}>, programs: list<array{id: string, name: string, degree: string, tenant: string|null, terms_count: int, kept: bool}>}>
     */
    private static function items(array $items, StudyProgramCatalogue $catalogue): array
    {
        $rows = [];
        foreach ($items as $item) {
            $programs = [];
            foreach ($item->programIds as $offset => $id) {
                $program = $catalogue->programs->get($id);
                $programs[] = [
                    'id' => $program->id,
                    'name' => $program->name,
                    'degree' => $program->degree,
                    'tenant' => self::tenant($catalogue, $program),
                    'terms_count' => (int) $program->getAttribute('terms_count'),
                    'kept' => $offset === 0,
                ];
            }

            $official = $item->official;
            $rows[] = [
                'key' => $item->key,
                'state_code' => $official->stateCode,
                'name' => $official->name,
                'name_en' => $official->nameEn,
                'degree' => $official->degree?->value,
                'tenant' => $catalogue->tenants->get($official->tenantAlias)?->shortname,
                'languages' => $official->languages,
                'language_note' => $official->languageNote,
                'restores' => $item->restores,
                'deregistered_on' => $official->deregisteredOn,
                'changes' => $item->changes,
                'programs' => $programs,
            ];
        }

        return $rows;
    }

    private static function tenant(StudyProgramCatalogue $catalogue, StudyProgram $program): ?string
    {
        return $catalogue->tenants->firstWhere('id', $program->tenant_id)?->shortname;
    }
}
