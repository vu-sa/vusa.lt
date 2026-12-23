<?php

namespace App\Actions\StudyPrograms;

use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MergeStudyPrograms
{
    /**
     * @param  Collection<array-key, StudyProgram>  $sources
     * @param  array<string, array{lt: string, en: string}>  $notes
     */
    public static function execute(StudyProgram $target, Collection $sources, array $notes = [], bool $preserveImplicitLanguages = true): void
    {
        $codes = $sources->pluck('state_code')->push($target->state_code)->reject(fn (?string $code): bool => $code === null)->uniqueStrict()->values();
        if ($codes->count() > 1) {
            throw ValidationException::withMessages([
                'source_study_program_ids' => __('study_program_import.merge_codes'),
            ]);
        }

        if ($target->state_code === null && $codes->isNotEmpty()) {
            $source = $sources->firstWhere('state_code', '===', $codes->first());
            $source->update(['state_code' => null]);
            $target->update(['state_code' => $codes->first()]);
        }

        $sourceIds = $sources->pluck('id')->all();
        $affected = DB::table('dutiable_study_program')
            ->whereIn('study_program_id', [...$sourceIds, ...array_keys($notes)])->select('dutiable_id');

        Dutiable::query()->whereIn('id', $affected)->with('studyPrograms')->lockForUpdate()
            ->chunkById(200, function ($terms) use ($target, $sourceIds, $notes, $preserveImplicitLanguages): void {
                foreach ($terms as $term) {
                    self::moveTerm($term, $target, $sourceIds, $notes, $preserveImplicitLanguages);
                }
            });

        SyncProgramCommittees::carryOver($sourceIds, [$target->id]);
        $sources->each->delete();
    }

    /**
     * @param  list<string>  $sourceIds
     * @param  array<string, array{lt: string, en: string}>  $notes
     */
    private static function moveTerm(Dutiable $term, StudyProgram $target, array $sourceIds, array $notes, bool $preserveImplicitLanguages): void
    {
        $updates = [];
        if (! array_filter($term->getTranslations('study_program_note'), filled(...))) {
            foreach ($notes as $id => $note) {
                if ($term->studyPrograms->contains($id)) {
                    $updates['study_program_note'] = json_encode($note, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                    break;
                }
            }
        }

        $sources = $term->studyPrograms->whereIn('id', $sourceIds);
        if ($sources->isNotEmpty()) {
            $before = $term->effectiveLanguages();
            $programmes = $term->studyPrograms->map(fn (StudyProgram $program): StudyProgram => $sources->contains($program->id) ? $target : $program)
                ->unique('id')->values();
            $term->setStudyPrograms($programmes->modelKeys());
            $term->setRelation('studyPrograms', $programmes);

            if ($term->languages === null && $before !== $term->effectiveLanguages()
                && ($preserveImplicitLanguages || $sources->contains(fn (StudyProgram $program): bool => $program->languages !== null))) {
                $updates['languages'] = json_encode($before, JSON_THROW_ON_ERROR);
            }
        }

        if ($updates !== []) {
            DB::table('dutiables')->where('id', $term->id)->update([...$updates, 'updated_at' => DB::raw('updated_at')]);
        }
    }
}
