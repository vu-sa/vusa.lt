<?php

namespace App\Http\Traits;

use App\Actions\Archive\ArchiveRecord;
use App\Actions\Archive\UnarchiveRecord;
use App\Contracts\Archivable;
use App\Contracts\KeepsHistory;
use App\Support\Archive\RecordHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

trait ArchivesRecords
{
    /** The edit form is closed to an archived record, so archiving from it leads to `$target`. */
    protected function archiveModel(Model&Archivable $record, string $entity, string $editUrl, string $target): RedirectResponse
    {
        app(ArchiveRecord::class)->execute($record, request()->user());

        return (url()->previous() === $editUrl ? redirect($target) : back())
            ->with('success', $this->entityMessage('archived', $entity));
    }

    /** Trashing hides a record's history from the people and meetings in it, so such a record is only archived. */
    protected function refuseDeletingHistory(KeepsHistory $record): ?RedirectResponse
    {
        $reason = RecordHistory::deleteBlockedReason($record);

        return $reason === null ? null : back()->with('error', $reason);
    }

    protected function unarchiveModel(Model&Archivable $record, string $entity): RedirectResponse
    {
        app(UnarchiveRecord::class)->execute($record, request()->user());

        return back()->with('success', $this->entityMessage('unarchived', $entity));
    }
}
