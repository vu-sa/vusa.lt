<?php

namespace App\Services;

use App\Actions\EnsureReservationCapacity;
use App\Contracts\Approvable;
use App\Enums\ApprovalDecision;
use App\Events\ApprovalDecisionMade;
use App\Events\ApprovalFlowCompleted;
use App\Events\ApprovalRequested;
use App\Models\Approval;
use App\Models\Pivots\ReservationResource;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type ApprovableModel = \Illuminate\Database\Eloquent\Model&\App\Contracts\Approvable
 */
class ApprovalService
{
    /**
     * Request approval for a model.
     * Dispatches ApprovalRequested event which triggers task creation and notifications.
     *
     * @param  ApprovableModel  $approvable
     */
    public function requestApproval(Model&Approvable $approvable): void
    {
        event(new ApprovalRequested($approvable));
    }

    /**
     * Create an approval decision for a model.
     *
     * @param  ApprovableModel  $approvable
     *
     * @throws \InvalidArgumentException If the decision is unavailable or the submission is stale
     */
    public function approve(
        Model&Approvable $approvable,
        User $user,
        ApprovalDecision $decision,
        ?string $notes = null,
        ?int $step = null,
        ?int $approvedQuantity = null,
        ?string $expectedState = null,
        bool $closingOldRequest = false,
        ?int $submission = null,
    ): Approval {
        return DB::transaction(function () use ($approvable, $user, $decision, $notes, $step, $approvedQuantity, $expectedState, $closingOldRequest, $submission): Approval {
            $this->lockApprovable($approvable, $submission);

            $step ??= $approvable->currentApprovalStep();
            $this->ensureDecisionAllowed($approvable, $user, $step, $decision, $expectedState);

            if ($approvable instanceof ReservationResource) {
                $this->applyReservationChecks($approvable, $user, $decision, $approvedQuantity, $closingOldRequest);
            }

            $approval = Approval::create([
                'approvable_type' => $approvable->getMorphClass(),
                'approvable_id' => $approvable->getKey(),
                'user_id' => $user->id,
                'decision' => $decision,
                'step' => $step,
                'notes' => $notes,
            ]);

            event(new ApprovalDecisionMade($approval, $approvable));
            $this->handlePostDecision($approvable, $decision, $step);

            if ($approvable instanceof ReservationResource) {
                app(LiveRecordChanges::class)->record('reservation', $approvable->reservation_id, $approvable->getConnection());
            }

            return $approval;
        });
    }

    /** @param ApprovableModel $approvable */
    private function lockApprovable(Model&Approvable $approvable, ?int $submission): void
    {
        if (! $approvable instanceof ReservationResource && ! $approvable instanceof Survey) {
            return;
        }

        // Not newQuery(): the lock must be taken on the connection this transaction runs on.
        $locked = $approvable::query()->lockForUpdate()->findOrFail($approvable->getKey());

        if ($locked instanceof Survey && $locked->submission !== $submission) {
            throw new \InvalidArgumentException(__('surveys.flash.stale_submission'));
        }

        $approvable->setRawAttributes($locked->getAttributes(), true);
        $approvable->unsetRelations();

        if ($locked instanceof ReservationResource) {
            Reservation::query()->lockForUpdate()->findOrFail($locked->reservation_id);
        }
    }

    /** @param ApprovableModel $approvable */
    private function ensureDecisionAllowed(Model&Approvable $approvable, User $user, int $step, ApprovalDecision $decision, ?string $expectedState): void
    {
        if (! $approvable->canBeApprovedBy($user, $step, $decision)) {
            throw new \InvalidArgumentException($approvable instanceof Survey
                ? __('surveys.flash.cannot_decide')
                : __('reservations.messages.decision_forbidden'));
        }

        // Before the transition check, so a stale dialog learns that the item changed.
        if ($approvable instanceof ReservationResource) {
            $this->ensureExpectedState($approvable, $expectedState);
        }

        if (! $approvable->isDecisionAllowed($decision)) {
            throw new \InvalidArgumentException(__('Šis veiksmas negalimas dabartinėje būsenoje.'));
        }
    }

    private function applyReservationChecks(
        ReservationResource $approvable,
        User $user,
        ApprovalDecision $decision,
        ?int $approvedQuantity,
        bool $closingOldRequest,
    ): void {
        // A dialog left open past the booking's end would otherwise reserve time already gone.
        if ($decision === ApprovalDecision::Approved && ! $closingOldRequest
            && $approvable->state->getValue() === 'created' && $approvable->end_time?->isPast()) {
            throw new \InvalidArgumentException(__('reservations.messages.approval_too_late'));
        }

        if ($decision === ApprovalDecision::Approved && $approvedQuantity !== null) {
            $this->ensureManaged($approvable, $user);
            $approvable->updateApprovedQuantity($approvedQuantity);
        }
    }

    /**
     * Drive an approvable all the way to its final approved state in one action.
     *
     * Approving advances a reservation resource one step along created → reserved → lent →
     * returned. Housekeeping — closing out a stale request nobody ever picked up — would otherwise
     * mean clicking through every step. This fast-forwards the chain, but does not bypass it: each
     * transition still goes through approve(), so authorization, state validation, the Approval
     * audit trail and the notifications all still happen.
     *
     * @param  ApprovableModel  $approvable
     * @return Collection<int, Approval> The approvals recorded, in order. Empty if nothing moved.
     *
     * @throws \InvalidArgumentException If the user may not approve the item.
     */
    public function fastForward(
        Model&Approvable $approvable,
        User $user,
        ?string $notes = null,
        int $maxSteps = 5
    ): Collection {
        $approvals = collect();

        // Checked up front: a participant may take the reserved → lent step alone, never the rest of the chain.
        if ($approvable instanceof ReservationResource) {
            $this->ensureManaged($approvable, $user);
        }

        // Bounded: the chain is 3 transitions long, the cap only guards against a future cycle.
        for ($i = 0; $i < $maxSteps; $i++) {
            if (! $approvable->isDecisionAllowed(ApprovalDecision::Approved)) {
                break;
            }

            $approvals->push(
                $this->approve($approvable, $user, ApprovalDecision::Approved, $notes, closingOldRequest: true)
            );

            $approvable->refresh();
        }

        return $approvals;
    }

    /**
     * Bulk approve multiple models.
     *
     * @param  Collection<int, ApprovableModel>  $approvables
     * @param  array<int|string, string>  $expectedStates
     * @return array{approvals: Collection<int, Approval>, errors: array<string>}
     */
    public function bulkApprove(
        Collection $approvables,
        User $user,
        ApprovalDecision $decision,
        ?string $notes = null,
        ?int $step = null,
        array $expectedStates = [],
    ): array {
        $approvals = collect();
        $errors = [];

        foreach ($approvables as $approvable) {
            try {
                $approval = $this->approve($approvable, $user, $decision, $notes, $step, expectedState: $expectedStates[$approvable->getKey()] ?? null);
                $approvals->push($approval);
            } catch (\InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }

        return ['approvals' => $approvals, 'errors' => $errors];
    }

    /**
     * Move one reservation resource back by one approved lifecycle step.
     *
     * @throws AuthorizationException If the user cannot backtrack the item.
     * @throws \InvalidArgumentException If the lifecycle state cannot be backtracked.
     */
    public function backtrack(
        ReservationResource $reservationResource,
        User $user,
        ?string $notes = null,
        ?string $expectedState = null,
    ): Approval {
        return DB::transaction(function () use ($reservationResource, $user, $notes, $expectedState): Approval {
            $lockedResource = $this->lockBacktrackItems(collect([$reservationResource]))->sole();

            if (! $lockedResource->isManagedBy($user)) {
                throw new AuthorizationException(__('reservations.messages.backtrack_forbidden'));
            }

            $this->ensureExpectedState($lockedResource, $expectedState);

            $targetState = $lockedResource->getBacktrackTargetState();

            if ($targetState === null) {
                throw new \InvalidArgumentException(__('reservations.messages.backtrack_invalid_state'));
            }

            $this->ensureBacktrackCapacity($lockedResource, $targetState::getMorphClass());

            $approval = $lockedResource->approvals()
                ->approved()
                ->latest('created_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($approval === null) {
                throw new \InvalidArgumentException(__('reservations.messages.backtrack_missing_approval'));
            }

            $approval->forceFill([
                'reverted_at' => now(),
                'reverted_by_id' => $user->id,
                'reversion_notes' => $notes,
            ])->save();

            if ($lockedResource->state->getValue() === 'returned') {
                $lockedResource->returned_at = null;
            }

            $lockedResource->state->transitionTo($targetState);
            app(LiveRecordChanges::class)->record('reservation', $lockedResource->reservation_id, $lockedResource->getConnection());

            return $approval;
        });
    }

    /**
     * @param  Collection<int, ReservationResource>  $reservationResources
     * @param  array<int|string, string>  $expectedStates
     * @return array{approvals: Collection<int, Approval>, errors: array<string>}
     */
    public function bulkBacktrack(Collection $reservationResources, User $user, ?string $notes = null, array $expectedStates = []): array
    {
        return DB::transaction(function () use ($reservationResources, $user, $notes, $expectedStates): array {
            $lockedResources = $this->lockBacktrackItems($reservationResources);
            foreach ($lockedResources as $lockedResource) {
                if (! $lockedResource->isManagedBy($user)) {
                    throw new AuthorizationException(__('reservations.messages.backtrack_forbidden'));
                }
            }

            $approvals = collect();
            $errors = [];

            foreach ($lockedResources as $reservationResource) {
                try {
                    $approvals->push($this->backtrack(
                        $reservationResource,
                        $user,
                        $notes,
                        $expectedStates[$reservationResource->id] ?? null,
                    ));
                } catch (\InvalidArgumentException $exception) {
                    $errors[] = $exception->getMessage();
                }
            }

            return ['approvals' => $approvals, 'errors' => $errors];
        });
    }

    private function ensureManaged(ReservationResource $item, User $user): void
    {
        if (! $item->isManagedBy($user)) {
            throw new \InvalidArgumentException(__('reservations.messages.decision_forbidden'));
        }
    }

    private function ensureExpectedState(ReservationResource $item, ?string $expectedState): void
    {
        if ($expectedState !== null && $item->state->getValue() !== $expectedState) {
            throw new \InvalidArgumentException(__('reservations.messages.item_already_changed'));
        }
    }

    /** @param Collection<int, ReservationResource> $items */
    private function lockBacktrackItems(Collection $items): Collection
    {
        $pivots = ReservationResource::query()->whereKey($items->map->getKey()->all())
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        // Item edits also lock pivots before locking the resource rows.
        Resource::query()->whereKey($pivots->pluck('resource_id')->all())
            ->orderBy('id')->lockForUpdate()->get();

        Reservation::query()->whereKey($pivots->pluck('reservation_id')->all())
            ->orderBy('id')->lockForUpdate()->get();

        $pivots->load(['resource.tenant', 'reservation.users']);

        return $items->map(fn (ReservationResource $item): ReservationResource => $pivots->get($item->id)
            ?? throw (new ModelNotFoundException)->setModel(ReservationResource::class, [$item->id]));
    }

    private function ensureBacktrackCapacity(ReservationResource $item, string $targetState): void
    {
        if (in_array($item->state->getValue(), ReservationResource::CAPACITY_STATES, true) ||
            ! in_array($targetState, ReservationResource::CAPACITY_STATES, true)) {
            return;
        }

        $period = $item->bookingPeriod($item->reservation);
        try {
            EnsureReservationCapacity::execute(
                [['id' => $item->resource_id, 'quantity' => $item->quantity]],
                $period->start,
                $period->end,
                $item->id,
            );
        } catch (ValidationException $exception) {
            throw new \InvalidArgumentException(__('reservations.messages.backtrack_capacity', [
                'resource' => $item->resource->name ?? $item->resource_id,
            ]), previous: $exception);
        }
    }

    /**
     * Handle logic after a decision is made.
     *
     * @param  ApprovableModel  $approvable
     */
    protected function handlePostDecision(Model&Approvable $approvable, ApprovalDecision $decision, int $step): void
    {
        // Refresh to get updated approval counts
        $approvable->refresh();

        // Terminating decisions (reject/cancel) immediately complete the flow
        if ($decision->isTerminating()) {
            $this->completeFlow($approvable, $decision, $step);

            return;
        }

        // Check if this step is now complete
        if ($approvable->isStepComplete($step)) {
            $flow = $approvable->getApprovalFlow();

            // If no flow or single step, complete the flow
            if (! $flow || $flow->isSingleStep()) {
                $this->completeFlow($approvable, ApprovalDecision::Approved, $step);

                return;
            }

            // Multi-step flow: check if fully approved
            if ($approvable->isFullyApproved()) {
                $this->completeFlow($approvable, ApprovalDecision::Approved, $step);

                return;
            }

            // Sequential flow: request approval for next step
            if ($flow->is_sequential) {
                event(new ApprovalRequested($approvable, $step + 1));
            }
        }
    }

    /**
     * Complete the approval flow.
     *
     * @param  ApprovableModel  $approvable
     */
    protected function completeFlow(Model&Approvable $approvable, ApprovalDecision $decision, int $step): void
    {
        // Call the model's completion hook
        $approvable->onApprovalComplete($decision, $step);

        // Dispatch flow completed event
        event(new ApprovalFlowCompleted($approvable, $decision));
    }

    /**
     * Get pending approvals for a user across all approvable types.
     *
     * @return Collection<int, Model>
     */
    public function getPendingApprovalsForUser(User $user, ?string $approvableType = null): Collection
    {
        // This is a placeholder - actual implementation would need to query
        // each approvable type and filter by user's permissions
        // For now, this serves as the interface definition
        return collect();
    }
}
