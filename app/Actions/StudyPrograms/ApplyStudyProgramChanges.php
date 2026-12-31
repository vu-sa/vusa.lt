<?php

namespace App\Actions\StudyPrograms;

use App\Enums\DegreeEnum;
use App\Enums\StudyLanguage;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\StudyPrograms\StudyProgramQueries;
use App\Support\StudyPrograms\OfficialStudyProgram;
use App\Support\StudyPrograms\StudyProgramCatalogue;
use App\Support\StudyPrograms\StudyProgramChange;
use App\Support\StudyPrograms\StudyProgramComparison;
use App\Support\StudyPrograms\StudyProgramImportException;
use App\Support\StudyPrograms\StudyProgramName;
use App\Support\StudyPrograms\StudyProgramSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class ApplyStudyProgramChanges
{
    /**
     * @param  list<string>  $skipped
     * @param  array<string, array{action: 'link'|'retire'|'leave'|'split', state_code?: ?string, state_codes?: list<string>, degrees?: list<string>}>  $decisions
     * @param  array<string, list<string>>  $languages
     * @param  array<string, int>  $tenants  Chosen for new programmes the list gives no faculty for
     * @return array{new: int, restored: int, changed: int, linked: int, merged: int, retired: int, split: int}
     */
    public static function execute(User $actor, ?StudyProgramSource $registry, ?StudyProgramSource $admission, string $fingerprint, array $skipped = [], array $decisions = [], array $languages = [], array $tenants = []): array
    {
        Gate::forUser($actor)->authorize('import', StudyProgram::class);

        return DB::transaction(function () use ($registry, $admission, $fingerprint, $skipped, $decisions, $languages, $tenants): array {
            $catalogue = StudyProgramQueries::load(lock: true);
            $comparison = BuildStudyProgramChanges::execute($registry, $admission, $catalogue);
            if (! hash_equals($comparison->fingerprint, $fingerprint)) {
                throw new StudyProgramImportException(__('study_program_import.stale'));
            }

            [$manualLinks, $retireIds, $manualSplits] = self::resolveDecisions($comparison, $decisions);
            self::validateLanguages($comparison, $manualLinks, $languages);
            $skippedKeys = array_fill_keys($skipped, true);
            $autoLinks = self::withoutSkipped($comparison->linked, $skipped);
            $changes = self::withoutSkipped($comparison->changed, $skipped);
            $new = self::withoutSkipped($comparison->new, $skipped);
            $retirements = self::withoutSkipped($comparison->deregistered, $skipped);
            $counts = ['new' => 0, 'restored' => 0, 'changed' => 0, 'linked' => 0, 'merged' => 0, 'retired' => 0, 'split' => 0];

            $links = $autoLinks + $manualLinks;
            foreach (array_keys($links) as $code) {
                $counts['merged'] += self::applyLink(
                    $comparison->official[$code],
                    array_merge($autoLinks[$code]->programIds ?? [], $manualLinks[$code] ?? []),
                    $registry, $admission, $catalogue, $languages[$code] ?? null, isset($skippedKeys[$code]),
                );
            }
            $counts['linked'] = count($links);
            $changes = array_diff_key($changes, $links);
            $new = array_diff_key($new, $links);

            foreach ($changes as $code => $item) {
                $target = $catalogue->programs->get($item->programIds[0]);
                $notes = self::notes([$target], array_column($item->changes, 'field'));
                self::update($target, $item, $catalogue, $languages[$code] ?? null, isset($registry->programs[$code]));
                if ($notes !== []) {
                    MergeStudyPrograms::execute($target, collect(), $notes);
                }
                $counts['changed']++;
            }

            foreach ($new as $code => $item) {
                $tenantId = $catalogue->tenants->get($item->official->tenantAlias)->id ?? $tenants[$code] ?? null;
                if ($tenantId !== null || $item->restores) {
                    $target = $item->restores ? $catalogue->programs->get($item->programIds[0]) : new StudyProgram;
                    self::createOrRestore($target, $item, $catalogue, $registry, $languages[$code] ?? null, $tenantId);
                    $counts[$item->restores ? 'restored' : 'new']++;
                }
            }

            $splits = array_diff_key($comparison->combined, $skippedKeys) + $manualSplits;
            foreach (self::applySplits($splits, $comparison, $catalogue, $registry, $admission, $languages) as $key => $count) {
                $counts[$key] += $count;
            }

            foreach ($retirements as $item) {
                $retireIds[] = $item->programIds[0];
            }
            foreach (array_unique($retireIds) as $id) {
                $catalogue->programs->get($id)->forceFill(['archived_at' => now()])->save();
                $counts['retired']++;
            }

            return $counts;
        }, attempts: 3);
    }

    /**
     * @param  array<string, array{state_codes: list<string>, degrees: list<string>, specialisations: array<string, list<string>>}>  $splits
     * @param  array<string, list<string>>  $languages
     * @return array{new: int, restored: int, split: int}
     */
    private static function applySplits(array $splits, StudyProgramComparison $comparison, StudyProgramCatalogue $catalogue, ?StudyProgramSource $registry, ?StudyProgramSource $admission, array $languages): array
    {
        $counts = ['new' => 0, 'restored' => 0, 'split' => 0];
        if ($splits === []) {
            return $counts;
        }

        $targets = StudyProgram::withTrashed()->whereIn('state_code', array_unique(array_merge(...array_column($splits, 'state_codes'))))
            ->get()->keyBy('state_code');
        foreach ($splits as $key => $split) {
            $source = $catalogue->programs->get(substr($key, strlen('split:')));
            $ids = [];
            $notes = [];
            foreach ($split['state_codes'] as $code) {
                $target = $targets->get($code);
                if ($target === null || $target->trashed()) {
                    $item = BuildStudyProgramChanges::item(
                        $comparison->official[$code], $target === null ? [] : [$target], $registry, $admission, $catalogue,
                        restores: $target !== null,
                    );
                    $target ??= new StudyProgram;
                    self::createOrRestore($target, $item, $catalogue, $registry, $languages[$code] ?? null, $source->tenant_id);
                    $counts[$item->restores ? 'restored' : 'new']++;
                    $targets->put($code, $target);
                }
                $ids[] = $target->id;
                array_push($notes, ...($split['specialisations'][$code] ?? []));
            }

            SplitStudyProgram::execute($source, $ids, $split['degrees'], $notes === [] ? null : implode(', ', array_unique($notes)));
            $counts['split']++;
        }

        return $counts;
    }

    /**
     * @param  list<string>|null  $languages
     */
    private static function createOrRestore(StudyProgram $target, StudyProgramChange $item, StudyProgramCatalogue $catalogue, ?StudyProgramSource $registry, ?array $languages, ?int $tenantId): void
    {
        if ($item->restores) {
            $target->restore();
        } elseif ($tenantId !== null) {
            $target->tenant_id = $tenantId;
        }

        self::update($target, $item, $catalogue, $languages, ! $item->restores || isset($registry->programs[$item->official->stateCode]), creating: ! $item->restores);
    }

    /**
     * @param  list<string>  $ids
     * @param  list<string>|null  $languages
     */
    private static function applyLink(OfficialStudyProgram $official, array $ids, ?StudyProgramSource $registry, ?StudyProgramSource $admission, StudyProgramCatalogue $catalogue, ?array $languages, bool $skipped): int
    {
        $code = $official->stateCode;
        $holder = $catalogue->programs->firstWhere('state_code', '===', $code);

        if ($holder !== null && ! $holder->trashed()) {
            $ids[] = $holder->id;
        }
        $rows = BuildStudyProgramChanges::sortMatches(array_values($catalogue->programs->only($ids)->all()));
        $target = $rows[0];
        if ($holder?->trashed()) {
            $holder->update(['state_code' => null]);
        }

        $item = BuildStudyProgramChanges::item($official, $rows, $registry, $admission, $catalogue);
        $rename = $target->state_code === null || isset($registry->programs[$code]);
        $keepTargetFields = $target->state_code !== null && $skipped;
        $notes = self::notes($rows, $keepTargetFields ? [] : array_column($item->changes, 'field'));
        if (! $keepTargetFields) {
            self::update($target, $item, $catalogue, $languages, $rename);
        }
        MergeStudyPrograms::execute($target, collect(array_slice($rows, 1)), $notes, preserveImplicitLanguages: false);

        return count($rows) - 1;
    }

    /**
     * @param  array<string, StudyProgramChange>  $items
     * @param  list<string>  $skipped
     * @return array<string, StudyProgramChange>
     */
    private static function withoutSkipped(array $items, array $skipped): array
    {
        return array_diff_key($items, array_fill_keys($skipped, true));
    }

    /**
     * @param  array<string, array{action: 'link'|'retire'|'leave'|'split', state_code?: ?string, state_codes?: list<string>, degrees?: list<string>}>  $decisions
     * @return array{array<string, list<string>>, list<string>, array<string, array{state_codes: list<string>, degrees: list<string>, specialisations: array<string, list<string>>}>}
     */
    private static function resolveDecisions(StudyProgramComparison $comparison, array $decisions): array
    {
        $links = [];
        $retire = [];
        $splits = [];
        foreach ($decisions as $id => $decision) {
            if (! isset($comparison->undecided[$id])) {
                throw ValidationException::withMessages(['decisions' => __('study_program_import.invalid_decision')]);
            }

            if ($decision['action'] === 'split') {
                $codes = $decision['state_codes'] ?? [];
                $degrees = $decision['degrees'] ?? [];
                if (($codes === [] && $degrees === []) || count($codes) > 20
                    || array_any($codes, fn (string $code): bool => ! isset($comparison->official[$code]) || $comparison->official[$code]->deregisteredOn !== null)
                    || array_diff($degrees, array_map(fn (DegreeEnum $degree): string => $degree->value, DegreeEnum::wholeLevels())) !== []) {
                    throw ValidationException::withMessages(['decisions' => __('study_program_import.invalid_split')]);
                }
                $splits['split:'.$id] = [
                    'state_codes' => $codes, 'degrees' => $degrees,
                    'specialisations' => $comparison->parts[$id]['specialisations'] ?? [],
                ];
            }
            if ($decision['action'] === 'retire') {
                $retire[] = $id;
            }
            if ($decision['action'] === 'link') {
                $code = $decision['state_code'] ?? '';
                $official = $comparison->official[$code] ?? null;
                if ($official === null || $official->deregisteredOn !== null) {
                    throw ValidationException::withMessages(['decisions' => __('study_program_import.invalid_link')]);
                }
                $links[$code][] = $id;
            }
        }

        return [$links, $retire, $splits];
    }

    /**
     * @param  array<string, list<string>>  $manualLinks
     * @param  array<string, list<string>>  $languages
     */
    private static function validateLanguages(StudyProgramComparison $comparison, array $manualLinks, array $languages): void
    {
        $items = $comparison->new + $comparison->linked + $comparison->changed + $manualLinks;
        foreach ($languages as $code => $values) {
            if (! isset($items[$code]) || ($comparison->official[$code]->languageNote ?? null) === null || $values === []
                || array_diff($values, StudyLanguage::values()) !== []) {
                throw ValidationException::withMessages(['languages' => __('study_program_import.invalid_languages')]);
            }
        }
    }

    /**
     * @param  list<StudyProgram>  $rows
     * @param  list<string>  $fields
     * @return array<string, array{lt: string, en: string}>
     */
    private static function notes(array $rows, array $fields): array
    {
        $notes = [];
        foreach ($rows as $offset => $row) {
            $names = $row->getTranslations('name');
            $lt = $offset > 0 || in_array('name_lt', $fields, true) ? ($names['lt'] ?? '') : '';
            $en = $offset > 0 || in_array('name_en', $fields, true) ? ($names['en'] ?? '') : '';
            $note = StudyProgramName::groupNote($lt) ?? StudyProgramName::groupNote($en);
            if ($note !== null) {
                $notes[$row->id] = $note;
            }
        }

        return $notes;
    }

    /** @param list<string>|null $languages */
    private static function update(StudyProgram $target, StudyProgramChange $item, StudyProgramCatalogue $catalogue, ?array $languages, bool $rename, bool $creating = false): void
    {
        $official = $item->official;
        $tenant = $catalogue->tenants->get($official->tenantAlias);
        $target->state_code = $official->stateCode;
        if ($rename) {
            $target->setTranslation('name', 'lt', $official->name);
        }
        if ($official->nameEn !== null) {
            $target->setTranslation('name', 'en', $official->nameEn);
        }
        if ($official->degree !== null || $creating) {
            $target->degree = ($official->degree ?? DegreeEnum::OTHER)->value;
        }
        if ($tenant !== null) {
            $target->tenant_id = $tenant->id;
        }
        $languages ??= $official->languages;
        if ($languages !== null) {
            $target->fill(['languages' => $languages]);
        }
        if ($item->restores || in_array(['field' => 'offered', 'from' => 'false', 'to' => 'true'], $item->changes, true)) {
            $target->archived_at = null;
        }
        $target->save();
    }
}
