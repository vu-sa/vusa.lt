<?php

namespace App\Actions\StudyPrograms;

use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use Illuminate\Support\Facades\DB;

final class SplitStudyProgram
{
    /**
     * @param  list<string>  $targetIds
     * @param  list<string>  $degrees
     */
    public static function execute(StudyProgram $source, array $targetIds, array $degrees, ?string $note): void
    {
        $source->dutiables()->with('studyPrograms')->lockForUpdate()
            ->chunkById(200, function ($terms) use ($source, $targetIds, $degrees, $note): void {
                foreach ($terms as $term) {
                    self::moveTerm($term, $source, $targetIds, $degrees, $note);
                }
            }, 'dutiables.id', 'id');

        SyncProgramCommittees::carryOver([$source->id], $targetIds);
        $source->delete();
    }

    /**
     * @param  list<string>  $targetIds
     * @param  list<string>  $degrees
     */
    private static function moveTerm(Dutiable $term, StudyProgram $source, array $targetIds, array $degrees, ?string $note): void
    {
        $ids = [];
        foreach ($term->studyPrograms as $program) {
            array_push($ids, ...($program->id === $source->id ? $targetIds : [$program->id]));
        }

        $updates = [];
        if ($source->languages !== null && $term->languages === null) {
            $updates['languages'] = json_encode($term->effectiveLanguages(), JSON_THROW_ON_ERROR);
        }
        if ($degrees !== []) {
            $updates['study_degrees'] = json_encode(array_values(array_unique([...$term->studyDegreeValues(), ...$degrees])), JSON_THROW_ON_ERROR);
        }
        if ($note !== null && ! array_filter($term->getTranslations('study_program_note'), filled(...))) {
            $updates['study_program_note'] = json_encode(['lt' => $note], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        }

        $term->setStudyPrograms($ids);
        if ($updates !== []) {
            DB::table('dutiables')->where('id', $term->id)->update([...$updates, 'updated_at' => DB::raw('updated_at')]);
        }
    }
}
