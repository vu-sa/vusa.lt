<?php

namespace App\Models;

use App\Contracts\Commentable;
use App\Models\Pivots\ReservationResource;
use App\Models\Pivots\ReservationUser;
use App\Models\Traits\HasComments;
use App\Models\Traits\HasTasks;
use App\Models\Traits\LogsModelActivity;
use App\Models\Traits\LogsRelationshipChanges;
use App\States\ReservationResource\Returned;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Laravel\Scout\Searchable;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;

/**
 * @property string $id
 * @property string $name
 * @property string|null $description
 * @property Carbon $start_time
 * @property Carbon $end_time
 * @property string|null $completed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, ReservationResource> $bookingItems
 * @property-read Collection<int, Comment> $comments
 * @property-read mixed $is_completed
 * @property-read Collection<int, Tenant> $reserverTenants
 * @property-read Collection<int, Tenant> $resourceTenants
 * @property-read ReservationUser|ReservationResource|null $pivot
 * @property-read Collection<int, \App\Models\Resource> $resources
 * @property-read Collection<int, Comment> $rootComments
 * @property-read Collection<int, Task> $tasks
 * @property-read Collection<int, User> $users
 * @property-read int|null $resource_tenants_count
 * @property-read int|null $reserver_tenants_count
 *
 * @method static \Database\Factories\ReservationFactory factory($count = null, $state = [])
 * @method static Builder<static>|Reservation inTenants(array<int, int|string> $tenantIds)
 * @method static Builder<static>|Reservation newModelQuery()
 * @method static Builder<static>|Reservation newQuery()
 * @method static Builder<static>|Reservation query()
 *
 * @mixin \Eloquent
 */
#[Unguarded]
#[Hidden(self::TENANT_RELATIONS)]
class Reservation extends Model implements Commentable
{
    use HasComments, HasFactory, HasRelationships, HasTasks, HasUlids, LogsModelActivity, LogsRelationshipChanges, Searchable;

    public const array TENANT_RELATIONS = ['reserverTenants', 'resourceTenants'];

    #[\Override]
    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
        ];
    }

    public function toSearchableArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
        ];
    }

    /** @return HasMany<ReservationResource, $this> */
    public function bookingItems(): HasMany
    {
        return $this->hasMany(ReservationResource::class);
    }

    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class)->using(ReservationResource::class)
            ->withPivot(['id', 'start_time', 'end_time', 'quantity', 'state', 'returned_at'])
            ->withTimestamps();
    }

    // TODO: maybe users can have roles inside the reservation (they already have a pivot table)
    /** @return BelongsToMany<User, $this, ReservationUser> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(ReservationUser::class)
            ->withTimestamps();
    }

    public function resourceTenants(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->resources(), (new Resource)->tenant())
            ->withTrashed('resources.deleted_at');
    }

    public function reserverTenants(): HasManyDeep
    {
        return $this->hasManyDeepFromRelationsWithConstraints($this->users(...), (new User)->current_or_upcoming_tenants(...));
    }

    /** @return Collection<int, Tenant> */
    public function owningTenants(): Collection
    {
        $this->loadMissing(self::TENANT_RELATIONS);

        return $this->resourceTenants->merge($this->reserverTenants);
    }

    /**
     * @param  Builder<static>  $query
     * @param  array<int, int|string>  $tenantIds
     */
    #[Scope]
    protected function inTenants(Builder $query, array $tenantIds): void
    {
        $inTenants = fn (Builder $tenants) => $tenants->whereIn('tenants.id', $tenantIds);

        $query->where(fn (Builder $reservation) => $reservation
            ->whereHas('resourceTenants', $inTenants)
            ->orWhereHas('reserverTenants', $inTenants));
    }

    protected function isCompleted(): Attribute
    {
        return Attribute::make(get: fn () => $this->resources->every(fn ($resource) => $resource->pivot->state::class === Returned::class));
    }

    #[\Override]
    protected static function booted(): void
    {
        static::deleting(function (Reservation $reservation): void {
            $reservation->resources()->detach();
            $reservation->users()->detach();
            $reservation->comments()->delete();
        });
    }
}
