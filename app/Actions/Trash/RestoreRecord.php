<?php

namespace App\Actions\Trash;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

class RestoreRecord
{
    /**
     * Restore a trashed record; a live one is left alone, so a double submit is harmless.
     *
     * @return string|null why it failed, or null once the record is live
     */
    public static function execute(Model $record): ?string
    {
        if (! method_exists($record, 'trashed') || ! $record->trashed()) {
            return null;
        }

        try {
            $record->restore(); // @phpstan-ignore method.notFound
        } catch (QueryException $exception) {
            // A unique value the record used to own may have been taken while it was in the trash.
            report($exception);

            return __('trash.restore_conflict');
        }

        return null;
    }
}
