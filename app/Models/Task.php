<?php

namespace App\Models;

use App\Actions\GetInstitutionIdsUserServes;
use App\Actions\HasNoCurrentAgendaAssignees;
use App\Actions\ResolveTaskAudience;
use App\Contracts\LockedByArchive;
use App\Support\Archive\ArchiveLock;
use App\Tasks\Enums\ActionType;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;

/**
 * @property string $id
 * @property string $name
 * @property string|null $description
 * @property ActionType|null $action_type
 * @property array<array-key, mixed>|null $metadata
 * @property Carbon|null $due_date
 * @property string $taskable_type
 * @property string $taskable_id
 * @property Carbon|null $completed_at
 * @property Carbon|null $cancelled_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read mixed $color
 * @property-read mixed $icon
 * @property-read Model|\Eloquent|null $taskable
 * @property-read Collection<int, Tenant> $tenants
 * @property-read Collection<int, User> $users
 * @property-read int|null $tenants_count
 *
 * @method static Builder<static>|Task cancelledAgenda()
 * @method static \Database\Factories\TaskFactory factory($count = null, $state = [])
 * @method static Builder<static>|Task fromPastTermOf(\App\Models\User $user)
 * @method static Builder<static>|Task inTenants(array<int, int|string> $tenantIds, array<class-string<Model>, array<int, int|string>> $taskableTenantIds)
 * @method static Builder<static>|Task incomplete()
 * @method static Builder<static>|Task later()
 * @method static Builder<static>|Task newModelQuery()
 * @method static Builder<static>|Task newQuery()
 * @method static Builder<static>|Task notFromPastTermOf(\App\Models\User $user)
 * @method static Builder<static>|Task notLater()
 * @method static Builder<static>|Task overdue()
 * @method static Builder<static>|Task query()
 * @method static Builder<static>|Task withListingRelations()
 *
 * @mixin \Eloquent
 */
#[Unguarded]
class Task extends Model implements LockedByArchive
{
    use HasFactory, HasRelationships, HasUlids;

    #[\Override]
    protected static function booted(): void
    {
        // task_user.task_id is a RESTRICT foreign key, so a task with assignees cannot be
        // deleted until its pivot rows go — without this, deleting a real task throws.
        static::deleting(function (Task $task): void {
            $task->users()->detach();
        });
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'action_type' => ActionType::class,
            'metadata' => 'array',
        ];
    }

    /** A person's own list leaves tasks due after this many days for later. */
    public const int UPCOMING_DAYS = 14;

    /** Someone assigned these or waits for the answer, so they show whatever their deadline. */
    private const array NEVER_LATER = [ActionType::Manual, ActionType::Approval];

    /** Pickup and return can genuinely be scheduled at midnight. */
    private const array TIMED_AT_MIDNIGHT = [ActionType::Pickup, ActionType::Return];

    /** @return array{0: string, 1: array{Carbon, Carbon, string, string}} */
    public static function overdueCondition(Carbon $at): array
    {
        return [
            "(due_date < ? and (due_date <> ? or coalesce(action_type, '') in (?, ?)))",
            [$at, $at->copy()->startOfDay(), ...array_column(self::TIMED_AT_MIDNIGHT, 'value')],
        ];
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        [$condition, $bindings] = self::overdueCondition(now());
        $query->whereNull('completed_at')->whereRaw($condition, $bindings);
    }

    /**
     * Open, overdue, and due soon task counts for a user in a single aggregate query.
     *
     * @return array{tasks_count: int, overdue_tasks_count: int, due_soon_tasks_count: int}
     */
    public static function openTaskCountsFor(User $user): array
    {
        return once(function () use ($user) {
            $now = now();
            $soon = $now->copy()->addDays(7);
            [$overdue, $bindings] = self::overdueCondition($now);
            $counts = $user->tasks()
                ->whereNull('completed_at')
                ->notFromPastTermOf($user)
                ->notLater()
                ->toBase()
                ->selectRaw('count(*) as tasks_count')
                ->selectRaw("sum(case when {$overdue} then 1 else 0 end) as overdue_tasks_count", $bindings)
                ->selectRaw("sum(case when due_date <= ? and not {$overdue} then 1 else 0 end) as due_soon_tasks_count", [$soon, ...$bindings])
                ->first();

            return [
                'tasks_count' => (int) ($counts->tasks_count ?? 0),
                'overdue_tasks_count' => (int) ($counts->overdue_tasks_count ?? 0),
                'due_soon_tasks_count' => (int) ($counts->due_soon_tasks_count ?? 0),
            ];
        });
    }

    /**
     * An agenda stays with someone who left until the grace period ends: they may still edit it.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function fromPastTermOf(Builder $query, User $user): void
    {
        $institutionIds = GetInstitutionIdsUserServes::execute($user);
        $recentlyLeftIds = Duty::query()
            ->whereHas('dutiables', fn (Builder $terms) => $terms
                ->overlapping(today()->subDays(HasNoCurrentAgendaAssignees::GRACE_DAYS)->toDateString(), today()->toDateString())
                ->whereMorphedTo('dutiable', $user))
            ->select('institution_id');

        $query->whereNotNull('action_type')
            ->whereNot(fn (Builder $task) => $task
                ->whereIn('action_type', self::AGENDA_ACTION_TYPES)
                ->whereNull('cancelled_at')
                ->whereHasMorph('taskable', [Meeting::class], fn (Builder $meeting) => $meeting
                    ->whereHas('institutions', fn (Builder $institutions) => $institutions->whereIn('institutions.id', $recentlyLeftIds))))
            ->whereIn('action_type', [...self::AGENDA_ACTION_TYPES, ActionType::PeriodicityGap])
            ->whereHasMorph('taskable', [Meeting::class, Institution::class], fn (Builder $taskable, string $type) => match ($type) {
                Meeting::class => $taskable->withTrashed()
                    ->whereHas('institutions', fn (Builder $institutions) => $institutions->withTrashed())
                    ->whereDoesntHave('institutions', fn (Builder $institutions) => $institutions->withTrashed()
                        ->whereIn('institutions.id', $institutionIds)),
                Institution::class => $taskable->withTrashed()->whereNotIn('institutions.id', $institutionIds),
                default => throw new \LogicException("Unsupported past-term taskable type [{$type}]."),
            });
    }

    /** @param  Builder<static>  $query */
    #[Scope]
    protected function notFromPastTermOf(Builder $query, User $user): void
    {
        $query->whereNot(fn (Builder $task) => $task->fromPastTermOf($user));
    }

    /**
     * Automatic tasks whose deadline is still too far away to ask the person about.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function later(Builder $query): void
    {
        $query->whereNotNull('action_type')
            ->whereNotIn('action_type', self::NEVER_LATER)
            ->where('due_date', '>=', self::laterFrom());
    }

    /** @param  Builder<static>  $query */
    #[Scope]
    protected function notLater(Builder $query): void
    {
        $query->where(fn (Builder $task) => $task
            ->whereNull('due_date')
            ->orWhere('due_date', '<', self::laterFrom())
            ->orWhereNull('action_type')
            ->orWhereIn('action_type', self::NEVER_LATER));
    }

    private static function laterFrom(): Carbon
    {
        return today()->addDays(self::UPCOMING_DAYS + 1);
    }

    /** @param  Builder<static>  $query */
    #[Scope]
    protected function cancelledAgenda(Builder $query): void
    {
        $query->whereIn('action_type', self::AGENDA_ACTION_TYPES)->whereNotNull('cancelled_at');
    }

    /**
     * Scope to incomplete tasks (not yet completed).
     */
    public function scopeIncomplete($query)
    {
        return $query->whereNull('completed_at');
    }

    /**
     * The morph aliases a task may hang off — what `taskable_type` stores and what
     * StoreTaskRequest accepts from the frontend.
     *
     * @var list<string>
     */
    public const TASKABLE_TYPES = [
        'institution',
        'meeting',
        'reservation',
        'survey',
        'user',
    ];

    public const array AGENDA_ACTION_TYPES = [ActionType::AgendaCreation, ActionType::AgendaCompletion];

    /** User tasks are personal, so their subject does not grant tenant access. */
    public const array TENANT_TASKABLE_PERMISSIONS = [
        Institution::class => 'institutions.read.padalinys',
        Meeting::class => 'meetings.read.padalinys',
        Reservation::class => 'reservations.read.padalinys',
        Survey::class => 'surveys.read.padalinys',
    ];

    public function taskable(): MorphTo
    {
        return $this->morphTo();
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /** @return list<string> */
    public function assigneeIds(): array
    {
        return $this->loadMissing('users')->users->modelKeys();
    }

    /**
     * Assignees who should still hear about this task — see {@see ResolveTaskAudience}.
     * Assignment itself is left alone; only the notification audience narrows.
     *
     * @return SupportCollection<int, User>
     */
    public function notifiableUsers(?SupportCollection $audienceMemo = null): SupportCollection
    {
        return ResolveTaskAudience::execute($this, $audienceMemo);
    }

    /** Assignees' non-ended units; they own the task only once its subject is hard-deleted. */
    public function tenants(): HasManyDeep
    {
        return $this->hasManyDeepFromRelationsWithConstraints($this->users(...), (new User)->current_or_upcoming_tenants(...));
    }

    /** Live subject if present, otherwise a trashed one (null only when hard-deleted). */
    public function taskableWithTrashed(): ?Model
    {
        $taskable = $this->loadMissing('taskable')->taskable;

        if ($taskable !== null || $this->taskable_type === '') {
            return $taskable;
        }

        /** @var Model|null $trashed */
        $trashed = $this->taskable()->withoutGlobalScope(SoftDeletingScope::class)->first();

        return $trashed;
    }

    /** @return Collection<int, Tenant> */
    public static function tenantsOfTaskable(Model $taskable): Collection
    {
        if ($taskable instanceof Institution) {
            return new Collection(array_filter([$taskable->loadMissing('tenant')->tenant]));
        }

        if ($taskable instanceof Meeting) {
            if (! $taskable->trashed()) {
                return $taskable->loadMissing('tenants')->tenants;
            }

            $tenantIds = $taskable->institutions()->withoutGlobalScope(SoftDeletingScope::class)->pluck('institutions.tenant_id')->filter()->unique()->all();

            return $tenantIds === [] ? new Collection : Tenant::query()->whereKey($tenantIds)->get();
        }

        if ($taskable instanceof Reservation || $taskable instanceof Survey) {
            return $taskable->owningTenants();
        }

        return new Collection;
    }

    /** @return Collection<int, Tenant> */
    public function owningTenants(): Collection
    {
        $taskable = $this->taskableWithTrashed();

        return $taskable === null
            ? $this->loadMissing('tenants')->tenants
            : self::tenantsOfTaskable($taskable);
    }

    /** @param  Builder<static>  $query */
    #[Scope]
    protected function withListingRelations(Builder $query): void
    {
        $query->with([
            'users:id,name,email,profile_photo_path',
            'tenants',
            'taskable' => fn (MorphTo $taskable) => $taskable->morphWith([
                Institution::class => ['tenant'],
                Meeting::class => ['tenants'],
                Reservation::class => Reservation::TENANT_RELATIONS,
                Survey::class => ['tenant'],
            ]),
        ]);
    }

    /**
     * @param  Builder<static>  $query
     * @param  array<int, int|string>  $tenantIds
     * @param  array<class-string<Model>, array<int, int|string>>  $taskableTenantIds
     */
    #[Scope]
    protected function inTenants(Builder $query, array $tenantIds, array $taskableTenantIds): void
    {
        $query->where(function (Builder $tasks) use ($tenantIds, $taskableTenantIds): void {
            foreach (array_keys(self::TENANT_TASKABLE_PERMISSIONS) as $type) {
                $ids = array_intersect($tenantIds, $taskableTenantIds[$type] ?? []);

                if ($ids !== []) {
                    $tasks->orWhereHasMorph('taskable', $type, fn (Builder $taskable) => match ($type) {
                        Institution::class => $taskable->withoutGlobalScope(SoftDeletingScope::class)
                            ->whereIn('institutions.tenant_id', $ids),
                        Meeting::class => $taskable->withoutGlobalScope(SoftDeletingScope::class)
                            ->whereHas('institutions', fn (Builder $institutions) => $institutions
                                ->withoutGlobalScope(SoftDeletingScope::class)
                                ->whereIn('institutions.tenant_id', $ids)),
                        Reservation::class => $taskable->inTenants($ids),
                        Survey::class => $taskable->withoutGlobalScope(SoftDeletingScope::class)
                            ->whereIn('surveys.tenant_id', $ids),
                    });
                }
            }

            // A task outlives a hard-deleted subject; it stays listed in its assignees' units so it can be cleared.
            $tasks->orWhere(fn (Builder $orphan) => $orphan
                ->whereDoesntHaveMorph('taskable', self::TASKABLE_TYPES, fn (Builder $taskable) => $taskable->withoutGlobalScope(SoftDeletingScope::class))
                ->whereHas('tenants', fn (Builder $tenants) => $tenants->whereIn('tenants.id', $tenantIds)));
        });
    }

    /**
     * Check if this task can be manually completed by users.
     */
    public function canBeManuallyCompleted(): bool
    {
        if ($this->action_type === null) {
            return true; // Legacy tasks without action_type are manual
        }

        return $this->action_type->canBeManuallyCompleted();
    }

    /**
     * Whether the user may remove this task outright.
     *
     * Automatic tasks included: whoever holds the delete permission may clear one that can no
     * longer complete itself. Separate from the policy call so the UI offers the action only
     * where it would succeed.
     */
    public function isDeletableBy(User $user): bool
    {
        return $user->can('delete', $this);
    }

    /**
     * Check if this task auto-completes based on system events.
     */
    public function isAutoCompletable(): bool
    {
        return ! $this->canBeManuallyCompleted();
    }

    /**
     * Check if this task is completed.
     */
    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * Closed because it no longer applied, not because anyone did it. `completed_at` is set too,
     * so every open-task query already skips it; only outcome counts need to tell the two apart.
     */
    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function hasTimedDeadline(): bool
    {
        return $this->due_date !== null
            && (! $this->due_date->isStartOfDay() || in_array($this->action_type, self::TIMED_AT_MIDNIGHT, true));
    }

    public function overdueSince(): ?Carbon
    {
        return $this->hasTimedDeadline() ? $this->due_date : $this->due_date?->copy()->addDay();
    }

    public function isOverdue(): bool
    {
        $at = $this->overdueSince();
        if ($this->isCompleted() || $at === null) {
            return false;
        }

        return $at->eq($this->due_date) ? $at->lt(now()->startOfSecond()) : $at->lte(now());
    }

    /**
     * Get progress information for tasks with metadata.
     * Returns null if no progress tracking, otherwise returns progress data.
     *
     * @return array{current: int, total: int, percentage: int}|null
     */
    public function getProgress(): ?array
    {
        if (! $this->metadata) {
            return null;
        }

        $total = $this->metadata['items_total'] ?? null;
        $completed = $this->metadata['items_completed'] ?? 0;

        if ($total === null || $total === 0) {
            return null;
        }

        return [
            'current' => $completed,
            'total' => $total,
            'percentage' => (int) round(($completed / $total) * 100),
        ];
    }

    /**
     * Update progress metadata and complete task if all items are done.
     */
    public function incrementProgress(int $amount = 1): bool
    {
        return DB::transaction(function () use ($amount): bool {
            $locked = $this->newQuery()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            $this->setRawAttributes($locked->getAttributes(), true);

            if (! $this->metadata || ! isset($this->metadata['items_total'])) {
                return false;
            }

            $metadata = $this->metadata;
            $metadata['items_completed'] = ($metadata['items_completed'] ?? 0) + $amount;

            $this->metadata = $metadata;
            $this->save();

            if ($metadata['items_completed'] >= $metadata['items_total']) {
                $this->completed_at = now();
                $this->save();

                return true;
            }

            return false;
        });
    }

    /**
     * Get the action type icon name for frontend display.
     */
    protected function icon(): Attribute
    {
        return Attribute::make(get: fn () => $this->action_type?->icon() ?? 'clipboard-check');
    }

    /**
     * Get the action type color for frontend display.
     */
    protected function color(): Attribute
    {
        return Attribute::make(get: fn () => $this->action_type?->color() ?? 'zinc');
    }

    public function archiveParents(): iterable
    {
        return [ArchiveLock::morphParent($this, 'taskable')];
    }
}
