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

        $targetLanguages = (new Dutiable)->setRelation('study_program', $target)->effectiveLanguages();

        foreach ($notes as $id => $note) {
            $emptyNotes = DB::table('dutiables')->where('study_program_id', $id)->orderBy('id')->lockForUpdate()
                ->get(['id', 'study_program_note'])
                ->filter(fn ($term) => ! array_filter((array) json_decode($term->study_program_note ?? 'null', true, flags: JSON_THROW_ON_ERROR), filled(...)));

            DB::table('dutiables')->whereIn('id', $emptyNotes->pluck('id'))->update([
                'study_program_note' => json_encode($note, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'updated_at' => DB::raw('updated_at'),
            ]);
        }

        foreach ($sources as $source) {
            $terms = DB::table('dutiables')->where('study_program_id', $source->id);
            $sourceLanguages = (new Dutiable)->setRelation('study_program', $source)->effectiveLanguages();

            if (($preserveImplicitLanguages || $source->languages !== null) && $sourceLanguages !== $targetLanguages) {
                (clone $terms)->whereNull('languages')->update([
                    'languages' => json_encode($sourceLanguages, JSON_THROW_ON_ERROR),
                    'updated_at' => DB::raw('updated_at'),
                ]);
            }

            $terms->update(['study_program_id' => $target->id, 'updated_at' => DB::raw('updated_at')]);
            $source->delete();
        }
    }
}
