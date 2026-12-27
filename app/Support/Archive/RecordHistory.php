<?php

namespace App\Support\Archive;

use App\Contracts\KeepsHistory;

final class RecordHistory
{
    /** What the record holds ("3 posėdžiai, 12 pareigybės laikotarpių"), or null when it can be deleted. */
    public static function describe(KeepsHistory $record): ?string
    {
        $present = array_filter($record->historyCounts());

        return $present === [] ? null : implode(', ', array_map(
            fn (string $noun, int $count): string => $count.' '.trans_choice($noun, $count),
            array_keys($present),
            $present,
        ));
    }

    public static function deleteBlockedReason(KeepsHistory $record): ?string
    {
        $history = self::describe($record);

        return $history === null ? null : __('archive.has_history', ['history' => $history]);
    }
}
