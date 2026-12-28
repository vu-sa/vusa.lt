<?php

namespace App\Models\Pivots;

use App\Contracts\Approvable;
use App\Enums\ApprovalDecision;
use App\Events\ReservationResourceCreated;
use App\Models\Activity;
use App\Models\Approval;
use App\Models\ApprovalFlow;
use App\Models\Comment;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Traits\HasApprovals;
use App\Models\Traits\HasComments;
use App\Models\Traits\LogsModelActivity;
use App\Models\User;
use App\Services\ModelAuthorizer;
use App\States\ReservationResource\Cancelled;
use App\States\ReservationResource\Created;
use App\States\ReservationResource\Lent;
use App\States\ReservationResource\Rejected;
use App\States\ReservationResource\ReservationResourceState;
use App\States\ReservationResource\Reserved;
use App\States\ReservationResource\Returned;
use App\Support\MorphMap;
use App\ValueObjects\TimeRange;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $reservation_id
 * @property string $resource_id
 * @property Carbon|null $start_time
 * @property Carbon|null $end_time
 * @property int $quantity
 * @property ReservationResourceState $state
 * @property Carbon|null $returned_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Activity> $activitiesAsSubject
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Approval> $approvals
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Comment> $comments
 * @property-read bool $approvable
 * @property-read Reservation $reservation
 * @property-read resource|null $resource
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Comment> $rootComments
 * @property-read mixed $state_properties
 * @property-read ReservationUser|null $pivot
 * @property-read \Illuminate\Database\Eloquent\Collection<int, User> $users
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationResource newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationResource newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationResource query()
 *
 * @mixin \Eloquent
 */
#[Appends(['state_properties'])]
#[Table(name: 'reservation_resource', key: 'id')]
#[Unguarded]
class ReservationResource extends Pivot implements Approvable
{
    use HasApprovals, HasComments, LogsModelActivity;

    /** Adding and removing items is logged on the reservation. */
    protected static array $recordEvents = ['updated'];

    /** Approvals keep their own record of every state change. */
    public function getActivitylogOptions(): LogOptions
    {
        return $this->defaultActivitylogOptions()->logExcept(['state', 'returned_at']);
    }

    public const array CAPACITY_STATES = ['created', 'reserved', 'lent'];

    /**
     * Indicates if the IDs are auto-incrementing.
     * Required for Pivot models with custom id column.
     */
    #[\Override]
    public $incrementing = true;

    #[\Override]
    protected $dispatchesEvents = [
        'created' => ReservationResourceCreated::class,
    ];

    #[\Override]
    protected function casts(): array
    {
        return [
            'state' => ReservationResourceState::class,
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function bookingPeriod(Reservation $reservation): TimeRange
    {
        if ($this->start_time !== null && $this->end_time !== null && $this->start_time->lt($this->end_time)) {
            return new TimeRange($this->start_time, $this->end_time);
        }

        return new TimeRange($reservation->start_time, $reservation->end_time);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function resource(): BelongsTo
    {
        return $this->belongsTo(Resource::class);
    }

    /** @return BelongsToMany<User, $this, ReservationUser> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'reservation_user', 'reservation_id', 'user_id', 'reservation_id')
            ->using(ReservationUser::class)
            ->withTimestamps();
    }

    /**
     * Check if the current user can approve this resource.
     */
    public function approvable(): bool
    {
        if (! auth()->user()) {
            return false;
        }

        return $this->canBeApprovedBy(auth()->user());
    }

    public function getApprovableAttribute(): bool
    {
        return $this->approvable();
    }

    protected function stateProperties(): Attribute
    {
        return Attribute::make(get: fn () => [
            'tagType' => $this->state->tagType(),
            'description' => $this->state->description(),
        ]);
    }

    // =========================================================================
    // Approvable Contract Implementation
    // =========================================================================

    /**
     * Handle approval completion - triggers state transitions.
     */
    public function onApprovalComplete(ApprovalDecision $decision, int $step): void
    {
        if ($this->isDecisionAllowed($decision)) {
            $this->state->transitionTo($this->targetStateFor($decision));
        }

        // Stamp the return time so "recently returned" can be reported without
        // leaning on updated_at, which any later write would move.
        if ($this->state instanceof Returned && $this->returned_at === null) {
            $this->forceFill(['returned_at' => now()])->save();
        }
    }

    /**
     * Get the users who can approve this resource at the given step.
     */
    public function getApproversForStep(int $step): Collection
    {
        // For ReservationResource, approvers are the resource managers
        return $this->resource->managers();
    }

    /**
     * Get the approval flow for this resource.
     * Falls back to global flow for ReservationResource type.
     */
    public function getApprovalFlow(): ?ApprovalFlow
    {
        // Try to find a global flow for ReservationResource
        return ApprovalFlow::query()
            ->where('flowable_type', MorphMap::alias(self::class))
            ->whereNull('flowable_id')
            ->first();
    }

    /**
     * Get the display name for this approvable in notifications.
     */
    public function getApprovalDisplayName(): string
    {
        return $this->reservation->name.' - '.$this->resource->name;
    }

    /**
     * Get the URL for viewing this approvable.
     */
    public function getApprovalUrl(): string
    {
        return route('reservations.show', $this->reservation_id);
    }

    /**
     * Check if a decision is allowed for the current state.
     *
     * This prevents saving approvals for invalid state transitions.
     * Uses the state machine's transition configuration from ReservationResourceState.
     */
    public function isDecisionAllowed(ApprovalDecision $decision): bool
    {
        $target = $this->targetStateFor($decision);

        return $target !== null && $this->state->canTransitionTo($target);
    }

    /** @return class-string<ReservationResourceState>|null */
    private function targetStateFor(ApprovalDecision $decision): ?string
    {
        return match ($decision) {
            ApprovalDecision::Approved => $this->getApproveTargetState(),
            ApprovalDecision::Rejected => Rejected::class,
            ApprovalDecision::Cancelled => Cancelled::class,
        };
    }

    /**
     * Get the target state for an approve action based on current state.
     */
    protected function getApproveTargetState(): ?string
    {
        return match ($this->state->getValue()) {
            'created' => Reserved::class,
            'reserved' => Lent::class,
            'lent' => Returned::class,
            default => null,
        };
    }

    /**
     * @return class-string<ReservationResourceState>|null
     */
    public function getBacktrackTargetState(): ?string
    {
        return match ($this->state->getValue()) {
            'reserved' => Created::class,
            'lent' => Reserved::class,
            'returned' => Lent::class,
            default => null,
        };
    }

    // =========================================================================
    // Partial quantity approval
    // =========================================================================

    /**
     * Update the quantity when a partial approval is made.
     * This allows resource managers to approve less than the requested quantity.
     */
    public function updateApprovedQuantity(int $quantity): void
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Quantity must be at least 1.');
        }

        if ($quantity > $this->quantity) {
            throw new \InvalidArgumentException('Approved quantity cannot exceed requested quantity.');
        }

        if ($quantity !== $this->quantity) {
            $this->update(['quantity' => $quantity]);
        }
    }

    // =========================================================================
    // Override canBeApprovedBy to include what people on the reservation may do
    // =========================================================================

    /**
     * Check if a user can approve this model at the given step with the given decision.
     * Managers decide everything; people on the reservation may cancel it and mark an approved item as collected.
     *
     * @param  ApprovalDecision|null  $decision  The decision being made (used for owner cancel check)
     */
    public function canBeApprovedBy(User $user, ?int $step = null, $decision = null): bool
    {
        if ($this->isManagedBy($user)) {
            return true;
        }

        if ($this->reservation->users()->where('users.id', $user->id)->exists()) {
            // A missing decision stays allowed for compatibility.
            return $decision === null
                || $decision === ApprovalDecision::Cancelled
                || ($decision === ApprovalDecision::Approved && $this->state->getValue() === 'reserved');
        }

        return false;
    }

    /** Whether the user manages this resource's tenant: the gate for undoing, closing out and changing quantities. */
    public function isManagedBy(User $user): bool
    {
        return app(ModelAuthorizer::class)
            ->scope($user, config('permission.resource_managership_indicating_permission'))
            ->allowsTenant($this->resource->tenant);
    }
}
