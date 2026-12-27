<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Archive\ArchiveTrashedRecord;
use App\Actions\Trash\ForceDeleteRecord;
use App\Actions\Trash\ResolveRestoredRecordUrl;
use App\Actions\Trash\RestoreWithRelated;
use App\Contracts\Archivable;
use App\Http\Controllers\AdminController;
use App\Http\Requests\Trash\BulkArchiveRequest;
use App\Http\Requests\Trash\BulkForceDeleteRequest;
use App\Http\Requests\Trash\BulkRestoreRequest;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

/**
 * Bulk actions shared by every trash view; `{collection}` is a key of `TrashCollections::MODELS`.
 */
class TrashController extends AdminController
{
    // Authorized in BulkRestoreRequest: every picked record.
    public function bulkRestore(BulkRestoreRequest $request): RedirectResponse
    {
        $roots = $request->records();
        $related = $request->relatedRecords();
        ['restored' => $restored, 'refusals' => $refusals] = RestoreWithRelated::execute($roots, $related, $request->user());
        $response = $this->respond($roots->count() + $related->count(), $refusals, 'trash.bulk_restored');

        $restoredRoots = array_values(array_filter($restored, fn (Model $record): bool => $roots->contains(fn (Model $root): bool => $root->is($record))));
        if ($roots->count() === 1 && count($restoredRoots) === 1
            && ($url = ResolveRestoredRecordUrl::execute($restoredRoots[0], $request->user())) !== null) {
            $response->with('toast_action', ['url' => $url]);
        }

        return $response;
    }

    // Authorized in BulkArchiveRequest: every picked record.
    public function bulkArchive(BulkArchiveRequest $request, ArchiveTrashedRecord $archive): RedirectResponse
    {
        return $this->runForEach(
            $request->records(),
            fn (Model $record): ?string => $record instanceof Archivable ? $archive->execute($record, $request->user()) : null,
            'trash.bulk_archived',
        );
    }

    // Authorized in BulkForceDeleteRequest: every picked record.
    public function bulkForceDelete(BulkForceDeleteRequest $request): RedirectResponse
    {
        return $this->runForEach(
            $request->records(),
            // Another record's cascade may have restored it since it was loaded.
            fn (Model $record): ?string => $record->getAttribute('deleted_at') === null
                ? __('trash.must_be_deleted_first')
                : ForceDeleteRecord::execute($record),
            'trash.bulk_permanently_deleted',
        );
    }

    /**
     * Each record stands alone: one refusal neither stops nor undoes the others.
     *
     * @param  Collection<int, Model>  $records
     * @param  Closure(Model): ?string  $action  returns why the record was refused
     */
    private function runForEach(Collection $records, Closure $action, string $messageKey): RedirectResponse
    {
        $refusals = [];

        foreach ($records as $record) {
            // Gone already when a selected parent took it along (navigation subtrees).
            $current = $record->fresh();
            $reason = $current === null ? null : $action($current);

            if ($reason !== null) {
                $refusals[] = $reason;
            }
        }

        return $this->respond($records->count(), $refusals, $messageKey);
    }

    /** @param  list<string>  $refusals */
    private function respond(int $total, array $refusals, string $messageKey): RedirectResponse
    {
        $done = $total - count($refusals);

        if ($refusals === []) {
            return back()->with('success', __($messageKey, ['count' => $done]));
        }

        $skipped = __('trash.bulk_skipped', ['count' => count($refusals), 'reason' => $refusals[0]]);

        return $done === 0
            ? back()->with('error', $skipped)
            : back()->with('warning', __($messageKey, ['count' => $done]).' '.$skipped);
    }
}
