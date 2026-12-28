<?php

namespace App\Rules;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/** `exists` rules for tables whose records can be archived as well as trashed. */
class SoftDeleteRules
{
    /** @param 'institutions'|'duties'|'study_programs'|'resources'|'duty_types'|'institution_types' $table */
    public static function existsOpen(string $table, string $column = 'id'): Exists
    {
        $rule = Rule::exists($table, $column)->withoutTrashed()->whereNull('archived_at');

        if ($table === 'duties') {
            $rule->where(fn (Builder $duties) => $duties->whereNotIn('institution_id', DB::table('institutions')
                ->whereNotNull('archived_at')->select('id')));
        }

        return $rule;
    }

    /**
     * Live rows that can be newly chosen, plus the archived ones the record already holds.
     *
     * @param  'study_programs'|'duty_types'|'institution_types'  $table
     * @param  array<int, int|string>  $heldIds
     */
    public static function existsOpenOrHeld(string $table, array $heldIds): Exists
    {
        return Rule::exists($table, 'id')->withoutTrashed()
            ->where(fn (Builder $rows) => $rows->where(fn (Builder $either) => $either->whereNull('archived_at')->orWhereIn('id', $heldIds)));
    }
}
