<?php

namespace App\Actions\Archive;

use App\Actions\Trash\RestoreRecord;
use App\Contracts\Archivable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ArchiveTrashedRecord
{
    public function __construct(private ArchiveRecord $archive) {}

    /** @return string|null why it stayed in the trash, or null once it is in the archive */
    public function execute(Model&Archivable $record, User $actor): ?string
    {
        try {
            return DB::transaction(function () use ($record, $actor): ?string {
                $reason = RestoreRecord::execute($record);

                if ($reason === null) {
                    $this->archive->execute($record, $actor);
                }

                return $reason;
            });
        } catch (ValidationException $exception) {
            // Restoring indexed the record at once; the rollback does not undo that.
            if (method_exists($record, 'unsearchable')) {
                $record->unsearchable();
            }

            return $exception->getMessage();
        }
    }
}
