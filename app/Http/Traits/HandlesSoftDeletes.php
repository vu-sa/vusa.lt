<?php

namespace App\Http\Traits;

use App\Actions\Trash\ForceDeleteRecord;
use App\Actions\Trash\ResolveRestoredRecordUrl;
use App\Actions\Trash\RestoreRecord;
use App\Contracts\GuardsForceDelete;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\RedirectResponse;

/**
 * Shared restore / permanent-delete behaviour for admin controllers of
 * soft-deletable models.
 *
 * Controllers keep a thin, route-model-bound wrapper that carries the
 * `#[Authorize]` attribute, and delegate the action and the flash redirect here:
 *
 * ```php
 * #[Authorize('restore', 'news')]
 * public function restore(News $news): RedirectResponse
 * {
 *     return $this->restoreModel($news);
 * }
 * ```
 *
 * Register both routes with `Route::softDeletes()` (AppServiceProvider), which binds
 * trashed models; `SoftDeleteRoutesConventionTest` checks every controller has them.
 */
trait HandlesSoftDeletes
{
    /**
     * Restore a soft-deleted model.
     *
     * The caller's `#[Authorize('restore', …)]` hits the model's `restore` policy, which reuses the
     * `{resource}.delete.{scope}` permission — restoring is the inverse of deleting,
     * so it deliberately does not introduce a permission of its own.
     *
     * Restoring can still fail at the database layer — a unique slot the record used
     * to own may have been taken while it sat in the trash — so it gets the same
     * QueryException treatment as permanent deletion rather than a 500.
     */
    protected function restoreModel(Model $model, ?string $message = null): RedirectResponse
    {
        $this->assertSoftDeletable($model);

        $wasTrashed = RestoreRecord::isTrashed($model);

        if (($reason = RestoreRecord::execute($model)) !== null) {
            return back()->with('error', $reason);
        }

        $response = back()->with('success', $message ?? __('trash.restored'));

        if ($wasTrashed && ! RestoreRecord::isTrashed($model)
            && ($url = ResolveRestoredRecordUrl::execute($model, request()->user())) !== null) {
            $response->with('toast_action', ['url' => $url]);
        }

        return $response;
    }

    /**
     * Permanently delete a soft-deleted model.
     *
     * Gated by the dedicated `{resource}.forceDelete.{scope}` permission. Only records
     * that are already trashed may be force-deleted: permanent deletion must always be
     * a deliberate second step taken from the trash view, never a one-click action on a
     * live record.
     *
     * Models that own records which must outlive them implement {@see GuardsForceDelete}
     * and are refused with an explanation. The QueryException fallback covers references
     * no model declares: a restricting foreign key must surface as an error toast, never
     * as a 500.
     */
    protected function forceDeleteModel(Model $model, ?string $message = null): RedirectResponse
    {
        $this->assertSoftDeletable($model);

        abort_unless(RestoreRecord::isTrashed($model), 403, __('trash.must_be_deleted_first'));

        if (($reason = ForceDeleteRecord::execute($model)) !== null) {
            return back()->with('error', $reason);
        }

        return back()->with('success', $message ?? __('trash.permanently_deleted'));
    }

    /**
     * Guard against wiring these actions up to a model that is not soft-deletable,
     * which would otherwise fail confusingly at the database layer.
     */
    private function assertSoftDeletable(Model $model): void
    {
        if (! in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
            throw new \LogicException($model::class.' does not use the SoftDeletes trait.');
        }
    }
}
