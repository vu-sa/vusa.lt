<?php

namespace App\Http\Traits;

use App\Actions\Archive\ArchiveRecord;
use App\Actions\Archive\UnarchiveRecord;
use App\Contracts\Archivable;
use App\Contracts\KeepsHistory;
use App\Models\Duty;
use App\Models\Institution;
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
        $succession = self::successionNotice($record);

        if ($succession !== null && ! request()->boolean('acknowledge_successor')) {
            return back()->withErrors(['successor' => $succession]);
        }

        app(UnarchiveRecord::class)->execute($record, request()->user());

        return back()->with('success', $this->entityMessage('unarchived', $entity));
    }

    private static function successionNotice(Model $record): ?string
    {
        if (! $record instanceof Duty && ! $record instanceof Institution) {
            return null;
        }

        $successors = $record->successors()->get()
            ->groupBy(fn (Model $successor): string => $successor->getRelationValue('pivot')->effective_on->toDateString())
            ->sortKeysDesc();

        return $successors->isEmpty() ? null : __('archive.taken_over', [
            'date' => $successors->keys()->first(),
            'names' => $successors->first()->map(fn (Model $successor): string => "„{$successor->getAttribute('name')}“")->join(', '),
        ]);
    }
}
