<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\Approvable;
use App\Enums\ApprovalDecision;
use App\Enums\ModelEnum;
use App\Http\Controllers\AdminController;
use App\Http\Requests\Approvals\BacktrackApprovalsRequest;
use App\Http\Requests\Approvals\BulkStoreApprovalRequest;
use App\Http\Requests\Approvals\ResolveApprovalsRequest;
use App\Http\Requests\Approvals\StoreApprovalRequest;
use App\Models\Approval;
use App\Models\Pivots\ReservationResource;
use App\Models\Traits\HasApprovals;
use App\Models\User;
use App\Services\ApprovalService;
use App\Support\MorphMap;

class ApprovalController extends AdminController
{
    public function __construct(protected ApprovalService $approvalService) {}

    /**
     * Store a new approval decision.
     */
    public function store(StoreApprovalRequest $request)
    {
        $validated = $request->validated();

        $approvable = $this->resolveApprovable($validated['approvable_type'], $validated['approvable_id']);

        if (! $approvable) {
            return back()->with('error', __('messages.approval.record_not_found'));
        }

        // ApprovalService::approve() has the final say via canBeApprovedBy(), but that is a
        // per-step approver check, not an access check — a coarse `view` gate here keeps the
        // endpoint from being a probe for records the user cannot see at all.
        $this->authorize('view', $approvable);

        $decision = ApprovalDecision::from($validated['decision']);
        $user = auth()->user();

        try {
            $this->approvalService->approve(
                $approvable,
                $user,
                $decision,
                $validated['notes'] ?? null,
                $validated['step'] ?? null,
                $validated['quantity'] ?? null,
                expectedState: $validated['expected_state'] ?? null,
                submission: isset($validated['submission']) ? (int) $validated['submission'] : null,
            );

            $message = match ($decision) {
                ApprovalDecision::Approved => __('messages.approval.approved'),
                ApprovalDecision::Rejected => __('messages.approval.rejected'),
                ApprovalDecision::Cancelled => __('messages.approval.cancelled'),
            };

            return back()->with('success', $message);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Bulk approve multiple items.
     */
    public function bulkStore(BulkStoreApprovalRequest $request)
    {
        $validated = $request->validated();

        if ($validated['approvable_type'] === ModelEnum::SURVEY->value) {
            return back()->with('error', __('surveys.flash.single_decision_only'));
        }

        $decision = ApprovalDecision::from($validated['decision']);
        $user = auth()->user();
        $notes = $validated['notes'] ?? null;
        $step = $validated['step'] ?? null;

        $approvables = collect($validated['approvable_ids'])
            ->map(fn ($id) => $this->resolveApprovable($validated['approvable_type'], $id))
            ->filter()
            // Same coarse gate as store(); bulkApprove() still applies canBeApprovedBy() per item.
            ->each(fn ($approvable) => $this->authorize('view', $approvable));

        $result = $this->approvalService->bulkApprove($approvables, $user, $decision, $notes, $step, $validated['expected_states']);
        $approvals = $result['approvals'];
        $errors = $result['errors'];

        $count = $approvals->count();

        // If no approvals succeeded and there are errors, show the first error
        if ($count === 0 && ! empty($errors)) {
            return back()->with('error', $errors[0]);
        }

        $message = match ($decision) {
            ApprovalDecision::Approved => __('messages.approval.bulk_approved', ['count' => $count]),
            ApprovalDecision::Rejected => __('messages.approval.bulk_rejected', ['count' => $count]),
            ApprovalDecision::Cancelled => __('messages.approval.bulk_cancelled', ['count' => $count]),
        };

        // If some succeeded but some failed, add warning about skipped items
        if (! empty($errors)) {
            $skipped = count($errors);
            $message .= ' '.__('messages.approval.skipped', ['skipped' => $skipped]);

            return back()->with(['success' => $message, 'toast_description' => implode(' ', array_unique($errors))]);
        }

        return back()->with('success', $message);
    }

    /**
     * Fully resolve items — advance them straight to their final approved state.
     *
     * Housekeeping for stale requests: closing out something nobody ever collected should not mean
     * clicking approve, hand over and mark returned in sequence. Each intermediate transition is
     * still recorded, so the history shows what happened.
     */
    public function resolve(ResolveApprovalsRequest $request)
    {
        $validated = $request->validated();

        if ($validated['approvable_type'] === ModelEnum::SURVEY->value) {
            return back()->with('error', __('surveys.flash.single_decision_only'));
        }

        $user = auth()->user();
        $notes = $validated['notes'] ?? null;

        $approvables = collect($validated['approvable_ids'])
            ->map(fn ($id) => $this->resolveApprovable($validated['approvable_type'], $id))
            ->filter()
            ->each(fn ($approvable) => $this->authorize('view', $approvable));

        $resolved = 0;
        $errors = [];

        foreach ($approvables->unique(fn ($approvable) => $approvable->getKey()) as $approvable) {
            try {
                if ($this->approvalService->fastForward($approvable, $user, $notes)->isNotEmpty()) {
                    $resolved++;
                }
            } catch (\InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($resolved === 0) {
            return back()->with('error', $errors[0] ?? __('messages.approval.resolve_failed'));
        }

        $message = __('messages.approval.resolved', ['count' => $resolved]);

        if (! empty($errors)) {
            $message .= ' '.__('messages.approval.skipped', ['skipped' => count($errors)]);
        }

        return back()->with('success', $message);
    }

    /**
     * Backtrack reservation resources by one approved lifecycle step.
     */
    public function backtrack(BacktrackApprovalsRequest $request)
    {
        $validated = $request->validated();
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $reservationResources = collect($validated['approvable_ids'])
            ->map(fn ($id) => $this->resolveApprovable($validated['approvable_type'], $id))
            ->filter(fn ($approvable) => $approvable instanceof ReservationResource)
            ->each(fn ($approvable) => $this->authorize('view', $approvable));

        $result = $this->approvalService->bulkBacktrack(
            $reservationResources,
            $user,
            $validated['notes'] ?? null,
            $validated['expected_states'],
        );

        $count = $result['approvals']->count();
        $errors = $result['errors'];

        if ($count === 0) {
            return back()->with('error', $errors[0] ?? __('reservations.messages.backtrack_failed'));
        }

        $message = trans_choice('reservations.messages.backtracked', $count, ['count' => $count]);

        if ($errors !== []) {
            $message .= ' '.trans_choice('reservations.messages.backtrack_skipped', count($errors), ['count' => count($errors)]);

            return back()->with(['success' => $message, 'toast_description' => implode(' ', array_unique($errors))]);
        }

        return back()->with('success', $message);
    }

    /**
     * Resolve the approvable model from its morph alias and ID.
     *
     * The alias comes straight from the morph map, so pivots resolve like any other model —
     * this used to rebuild a class name out of the string and needed a hardcoded exception
     * for ReservationResource, which does not live under App\Models.
     */
    protected function resolveApprovable(string $type, string $id)
    {
        $modelClass = MorphMap::classFor($type);

        if ($modelClass === null) {
            return null;
        }

        $model = $modelClass::find($id);

        // Verify model implements required interfaces
        if (! $model) {
            return null;
        }

        $traits = class_uses_recursive($model);

        if (! isset($traits[HasApprovals::class])) {
            return null;
        }

        if (! $model instanceof Approvable) {
            return null;
        }

        return $model;
    }
}
