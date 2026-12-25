<?php

namespace App\Actions\StudyPrograms;

use App\Models\Institution;
use App\Models\StudyProgram;
use Illuminate\Support\Facades\DB;

/** The one write path for the links between study programmes and the committees that look after them. */
final class SyncProgramCommittees
{
    /** @param list<string> $programIds */
    public static function forInstitution(Institution $institution, array $programIds): void
    {
        self::sync($institution, 'studyPrograms', $programIds);
    }

    /** @param list<string> $institutionIds */
    public static function forProgram(StudyProgram $program, array $institutionIds): void
    {
        self::sync($program, 'institutions', $institutionIds);
    }

    /**
     * Copied rather than moved, so a source restored from the trash still has its committees.
     *
     * @param  list<string>  $sourceIds
     * @param  list<string>  $targetIds
     */
    public static function carryOver(array $sourceIds, array $targetIds): void
    {
        $institutionIds = DB::table('institution_study_program')->whereIn('study_program_id', $sourceIds)->distinct()->pluck('institution_id');

        DB::table('institution_study_program')->insertOrIgnore($institutionIds->crossJoin($targetIds)
            ->map(fn (array $pair): array => ['institution_id' => $pair[0], 'study_program_id' => $pair[1]])->all());
    }

    /**
     * A plain sync() would also drop links to trashed records, which the form never lists.
     *
     * @param  'studyPrograms'|'institutions'  $relation
     * @param  list<string>  $ids
     */
    private static function sync(Institution|StudyProgram $owner, string $relation, array $ids): void
    {
        $owner->auditRelationChange($relation, function () use ($owner, $ids): void {
            $links = $owner instanceof Institution ? $owner->studyPrograms() : $owner->institutions();
            $removed = array_diff($links->pluck($links->getRelated()->getQualifiedKeyName())->all(), $ids);

            if ($removed !== []) {
                $links->detach($removed);
            }
            $links->syncWithoutDetaching($ids);
        });

        $owner->unsetRelation($relation);
    }
}
