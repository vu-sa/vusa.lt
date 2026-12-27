<?php

namespace App\Rules;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Validation-rule helpers for soft-deletable tables.
 *
 * Laravel's `exists` rule queries the table directly, so it happily matches a
 * soft-deleted row. Anything downstream then resolves the id through Eloquent —
 * which *does* apply the soft-delete scope — and gets null, so validation passing
 * is precisely what turns a rejected input into a 500 further in.
 */
class SoftDeleteRules
{
    /**
     * `exists`, restricted to rows that have not been soft-deleted.
     */
    public static function existsLive(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->whereNull('deleted_at');
    }

    /** @param 'institutions'|'duties'|'study_programs'|'resources'|'duty_types'|'institution_types' $table */
    public static function existsOpen(string $table, string $column = 'id'): Exists
    {
        $rule = self::existsLive($table, $column)->whereNull('archived_at');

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
        return self::existsLive($table)
            ->where(fn (Builder $rows) => $rows->where(fn (Builder $either) => $either->whereNull('archived_at')->orWhereIn('id', $heldIds)));
    }
}
