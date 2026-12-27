<?php

namespace App\Services\Reservations;

use App\Actions\LoadReservationResourceApprovals;
use App\Enums\ApprovalDecision;
use App\Models\Approval;
use App\Models\Pivots\ReservationResource;
use App\Models\Reservation;
use App\Models\ReservationDraft;
use App\Models\ReservationDraftItem;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\User;
use App\Services\ModelAuthorizer;
use App\Services\ResourceCapacityCalculator;
use App\ValueObjects\TimeRange;
use Illuminate\Support\Collection;

final class ReservationPresenter
{
    public const array EAGER_LOADS = [
        'resources.tenant:id,shortname',
        'resources.media',
        'users:id,name,email,profile_photo_path',
    ];

    /**
     * @param  iterable<Reservation>  $reservations
     * @return list<array{
     *     id: string, name: string, description: string|null,
     *     start_time: string, end_time: string, created_at: string, updated_at: string,
     *     merge?: array{keep: bool, remove: bool},
     *     users: list<array{id: string, name: string, email?: string|null, profile_photo_path: string|null}>,
     *     resources: list<array{
     *         id: string, name: string, image_url: string|null, photo_url: string|null, tenant: array{id: int, shortname: string},
     *         pivot: array{
     *             id: int, reservation_id: string, resource_id: string,
     *             start_time: string|null, end_time: string|null, returned_at: string|null, updated_at: string,
     *             quantity: int, state: string, state_properties: array{tagType: string, description: string},
     *             approvable: bool, backtrackable: bool, cancellable: bool, lendable: bool
     *         }
     *     }>
     * }>
     */
    public static function tableRows(iterable $reservations, User $user, ModelAuthorizer $authorizer, bool $includeMergeAbilities = false, bool $includeUserEmails = true): array
    {
        $reservations = collect($reservations);
        LoadReservationResourceApprovals::execute($reservations, [
            'approvals:id,approvable_type,approvable_id,decision,reverted_at',
        ]);

        // Resolve once instead of repeating authorization queries for every pivot.
        $managedTenantIds = self::managedTenantIds($user, $authorizer);

        return $reservations->map(function (Reservation $reservation) use ($managedTenantIds, $user, $includeMergeAbilities, $includeUserEmails): array {
            $isParticipant = $reservation->users->contains('id', $user->id);

            $canViewForMerge = $includeMergeAbilities && $user->can('view', $reservation);

            return [
                ...($includeMergeAbilities ? ['merge' => [
                    'keep' => $canViewForMerge && $user->can('update', $reservation),
                    'remove' => $canViewForMerge && $user->can('delete', $reservation),
                ]] : []),
                'id' => $reservation->id,
                'name' => $reservation->name,
                'description' => $reservation->description,
                'start_time' => $reservation->start_time->toJSON(),
                'end_time' => $reservation->end_time->toJSON(),
                'created_at' => $reservation->created_at->toJSON(),
                'updated_at' => $reservation->updated_at->toJSON(),
                'users' => $reservation->users
                    ->map(fn (User $manager): array => [
                        'id' => $manager->id,
                        'name' => $manager->name,
                        ...($includeUserEmails ? ['email' => $manager->email] : []),
                        'profile_photo_path' => $manager->profile_photo_path,
                    ])
                    ->values()
                    ->all(),
                'resources' => $reservation->resources
                    ->map(fn (Resource $resource): array => self::tableResourceRow($resource, $managedTenantIds, $isParticipant))
                    ->values()
                    ->all(),
            ];
        })->values()->all();
    }

    /**
     * Full payload for the reservation record page (`ShowReservation.vue`).
     *
     * @return array{
     *     id: string, name: string, description: string|null,
     *     start_time: string, end_time: string, created_at: string, updated_at: string,
     *     users: list<array{id: string, name: string, email: string|null, phone: string|null, profile_photo_path: string|null}>,
     *     resources: list<array{
     *         id: string, name: string, image_url: string|null, photo_url: string|null, location: string|null, identifier: string|null, capacity: int,
     *         tenant: array{id: int, shortname: string},
     *         managers: list<array{id: string, name: string, email: string|null, profile_photo_path: string|null, phone: string|null}>,
     *         lowestCapacityAtDateTimeRange: int,
     *         can_edit: bool,
     *         pivot: array{
     *             id: int, reservation_id: string, resource_id: string,
     *             start_time: string|null, end_time: string|null, returned_at: string|null,
     *             created_at: string, updated_at: string,
     *             quantity: int, state: string,
     *             approvable: bool, backtrackable: bool, cancellable: bool, lendable: bool,
     *             approvals: list<array{
     *                 id: string, decision: string, step: int, notes: string|null,
     *                 created_at: string, reverted_at: string|null, reversion_notes: string|null,
     *                 user: array{id: string|null, name: string, profile_photo_path: string|null}|null,
     *                 reverted_by: array{id: string|null, name: string, profile_photo_path: string|null}|null
     *             }>
     *         }
     *     }>
     * }
     */
    public static function record(Reservation $reservation, User $user, ModelAuthorizer $authorizer): array
    {
        $managedTenantIds = self::managedTenantIds($user, $authorizer);
        $participants = $reservation->users;
        $lowestCapacities = ResourceCapacityCalculator::lowestCapacitiesForItems($reservation);
        $isParticipant = $participants->contains('id', $user->id);

        return [
            'id' => $reservation->id,
            'name' => $reservation->name,
            'description' => $reservation->description,
            'start_time' => $reservation->start_time->toJSON(),
            'end_time' => $reservation->end_time->toJSON(),
            'created_at' => $reservation->created_at->toJSON(),
            'updated_at' => $reservation->updated_at->toJSON(),
            'users' => $participants
                ->map(fn (User $participant): array => [
                    'id' => (string) $participant->id,
                    'name' => $participant->name,
                    'email' => $participant->email,
                    'phone' => $participant->phone,
                    'profile_photo_path' => $participant->profile_photo_path,
                ])
                ->values()
                ->all(),
            'resources' => $reservation->resources
                ->map(fn (Resource $resource): array => self::recordResourceRow($resource, $user, $managedTenantIds, $isParticipant, $lowestCapacities[$resource->pivot->id]))
                ->values()
                ->all(),
        ];
    }

    /**
     * Reservable resources with calculated remaining capacity for the add/edit resource sheet.
     *
     * @param  array{start: mixed, end: mixed}  $dateTimeRange
     * @param  list<string>  $exceptReservations
     * @param  list<string>  $exceptResources
     * @return list<array{
     *     id: string, name: string, is_reservable: bool, capacity: int, tenant_id: int,
     *     tenant: array{id: int, shortname: string},
     *     capacityAtDateTimeRange: array<int, array<string, mixed>>,
     *     lowestCapacityAtDateTimeRange: int
     * }>
     */
    public static function availableResources(array $dateTimeRange, array $exceptReservations, array $exceptResources): array
    {
        $resources = Resource::query()
            ->with('tenant')
            ->select(['id', 'name', 'is_reservable', 'capacity', 'tenant_id', 'archived_at'])
            ->get();

        $timelines = ResourceCapacityCalculator::timelinesForResources(
            $resources,
            new TimeRange($dateTimeRange['start'], $dateTimeRange['end']),
            $exceptReservations,
            $exceptResources,
        );

        $rows = [];

        foreach ($resources as $resource) {
            $capacityAtDateTimeRange = $timelines[$resource->id];

            $rows[] = [
                'id' => (string) $resource->id,
                'name' => (string) $resource->name,
                'is_reservable' => $resource->is_reservable && ! $resource->isArchived(),
                'capacity' => (int) $resource->capacity,
                'tenant_id' => (int) $resource->tenant_id,
                'tenant' => [
                    'id' => (int) $resource->tenant->id,
                    'shortname' => __($resource->tenant->shortname),
                ],
                'capacityAtDateTimeRange' => $capacityAtDateTimeRange,
                'lowestCapacityAtDateTimeRange' => (int) $resource->lowestCapacityAtDateTimeRange($capacityAtDateTimeRange),
            ];
        }

        return $rows;
    }

    /**
     * Equipment categories that hold at least one reservable item, for quick browsing on the overview.
     *
     * @return list<array{id: int, name: string, filter_value: string, count: int}>
     */
    public static function browseCategories(): array
    {
        $reservable = fn ($query) => $query->where('is_reservable', true)->whereNull('archived_at');
        $categories = ResourceCategory::query()
            ->whereHas('resources', $reservable)
            ->withCount(['resources as reservable_count' => $reservable])
            ->orderByDesc('reservable_count')
            ->get();

        $rows = [];

        foreach ($categories as $category) {
            $filterValue = (string) $category->getTranslation('name', 'lt');

            if ($filterValue === '') {
                continue;
            }

            $rows[] = [
                'id' => (int) $category->id,
                'name' => (string) $category->name,
                'filter_value' => $filterValue,
                'count' => (int) $category->getAttribute('reservable_count'),
            ];
        }

        return $rows;
    }

    /** @return Collection<int, int|string> */
    private static function managedTenantIds(User $user, ModelAuthorizer $authorizer): Collection
    {
        return $authorizer
            ->tenants($user, config('permission.resource_managership_indicating_permission'))
            ->pluck('id');
    }

    /**
     * @param  Collection<int, int|string>  $managedTenantIds
     * @return array{approvable: bool, backtrackable: bool, cancellable: bool, lendable: bool}
     */
    private static function pivotFlags(ReservationResource $pivot, Resource $resource, Collection $managedTenantIds, bool $isParticipant): array
    {
        $state = $pivot->state->getValue();
        $managed = $managedTenantIds->contains($resource->tenant_id);

        return [
            'approvable' => $managed,
            'backtrackable' => $managed
                && in_array($state, ['reserved', 'lent', 'returned'], true)
                && $pivot->approvals->contains(
                    fn (Approval $approval): bool => $approval->decision === ApprovalDecision::Approved
                        && $approval->reverted_at === null
                ),
            'cancellable' => $isParticipant && in_array($state, ['created', 'reserved'], true),
            // A manager has the full hand-over action instead.
            'lendable' => $isParticipant && ! $managed && $state === 'reserved',
        ];
    }

    /**
     * @param  Collection<int, int|string>  $managedTenantIds
     * @return array{
     *     id: string, name: string, image_url: string|null, photo_url: string|null, tenant: array{id: int, shortname: string},
     *     pivot: array{
     *         id: int, reservation_id: string, resource_id: string,
     *         start_time: string|null, end_time: string|null, returned_at: string|null, updated_at: string,
     *         quantity: int, state: string, state_properties: array{tagType: string, description: string},
     *         approvable: bool, backtrackable: bool, cancellable: bool, lendable: bool
     *     }
     * }
     */
    private static function tableResourceRow(Resource $resource, Collection $managedTenantIds, bool $isParticipant): array
    {
        $pivot = $resource->pivot;
        $flags = self::pivotFlags($pivot, $resource, $managedTenantIds, $isParticipant);
        $image = $resource->imageData('images');

        return [
            'id' => $resource->id,
            'name' => $resource->name,
            'image_url' => $image['thumb'] ?? null,
            'photo_url' => $image['url'] ?? null,
            'tenant' => [
                'id' => $resource->tenant->id,
                'shortname' => $resource->tenant->shortname,
            ],
            'pivot' => [
                'id' => $pivot->id,
                'reservation_id' => $pivot->reservation_id,
                'resource_id' => $pivot->resource_id,
                'start_time' => $pivot->start_time?->toJSON(),
                'end_time' => $pivot->end_time?->toJSON(),
                'returned_at' => $pivot->returned_at?->toJSON(),
                // Fallback for returned_at, which is only stamped on items returned since it started being written.
                'updated_at' => $pivot->updated_at->toJSON(),
                'quantity' => $pivot->quantity,
                'state' => $pivot->state->getValue(),
                'state_properties' => $pivot->state_properties,
                ...$flags,
            ],
        ];
    }

    /**
     * @param  Collection<int, int|string>  $managedTenantIds
     * @return array{
     *     id: string, name: string, image_url: string|null, photo_url: string|null, location: string|null, identifier: string|null, capacity: int,
     *     tenant: array{id: int, shortname: string},
     *     managers: list<array{id: string, name: string, email: string|null, profile_photo_path: string|null, phone: string|null}>,
     *     lowestCapacityAtDateTimeRange: int,
     *     can_edit: bool,
     *     pivot: array{
     *         id: int, reservation_id: string, resource_id: string,
     *         start_time: string|null, end_time: string|null, returned_at: string|null,
     *         created_at: string, updated_at: string,
     *         quantity: int, state: string,
     *         approvable: bool, backtrackable: bool, cancellable: bool, lendable: bool,
     *         approvals: list<array{
     *             id: string, decision: string, step: int, notes: string|null,
     *             created_at: string, reverted_at: string|null, reversion_notes: string|null,
     *             user: array{id: string|null, name: string, profile_photo_path: string|null}|null,
     *             reverted_by: array{id: string|null, name: string, profile_photo_path: string|null}|null
     *         }>
     *     }
     * }
     */
    private static function recordResourceRow(
        Resource $resource,
        User $user,
        Collection $managedTenantIds,
        bool $isParticipant,
        int $lowestCapacity,
    ): array {
        $pivot = $resource->pivot;
        $flags = self::pivotFlags($pivot, $resource, $managedTenantIds, $isParticipant);

        $image = $resource->imageData('images');

        return [
            'id' => (string) $resource->id,
            'name' => (string) $resource->name,
            'image_url' => $image['thumb'] ?? null,
            'photo_url' => $image['url'] ?? null,
            'location' => $resource->location,
            'identifier' => $resource->identifier,
            'capacity' => (int) $resource->capacity,
            'tenant' => [
                'id' => (int) $resource->tenant->id,
                'shortname' => (string) $resource->tenant->shortname,
            ],
            'managers' => ResourcePresenter::managers($resource, withPhone: true),
            'lowestCapacityAtDateTimeRange' => $lowestCapacity,
            // Per resource: `resources.update.padalinys` is tenant-scoped, so one flag would be wrong.
            'can_edit' => $user->can('update', $resource),
            'pivot' => [
                'id' => (int) $pivot->id,
                'reservation_id' => (string) $pivot->reservation_id,
                'resource_id' => (string) $pivot->resource_id,
                'start_time' => $pivot->start_time?->toJSON(),
                'end_time' => $pivot->end_time?->toJSON(),
                'returned_at' => $pivot->returned_at?->toJSON(),
                'created_at' => $pivot->created_at->toJSON(),
                'updated_at' => $pivot->updated_at->toJSON(),
                'quantity' => (int) $pivot->quantity,
                'state' => $pivot->state->getValue(),
                ...$flags,
                'approvals' => self::formatApprovals($pivot->approvals),
            ],
        ];
    }

    /**
     * @param  Collection<int, Approval>  $approvals
     * @return list<array{
     *     id: string, decision: string, step: int, notes: string|null,
     *     created_at: string, reverted_at: string|null, reversion_notes: string|null,
     *     user: array{id: string|null, name: string, profile_photo_path: string|null}|null,
     *     reverted_by: array{id: string|null, name: string, profile_photo_path: string|null}|null
     * }>
     */
    private static function formatApprovals(Collection $approvals): array
    {
        return $approvals
            ->sortByDesc('created_at')
            ->map(fn (Approval $approval): array => [
                'id' => (string) $approval->id,
                'decision' => $approval->decision->value,
                'step' => (int) $approval->step,
                'notes' => $approval->notes,
                'created_at' => $approval->created_at->toJSON(),
                'reverted_at' => $approval->reverted_at?->toJSON(),
                'reversion_notes' => $approval->reversion_notes,
                'user' => self::approvalActor($approval->user, $approval->user_name),
                'reverted_by' => self::approvalActor($approval->revertedBy, $approval->reverted_by_name),
            ])
            ->values()
            ->all();
    }

    /** @return array{id: string|null, name: string, profile_photo_path: string|null}|null */
    public static function approvalActor(?User $user, ?string $savedName): ?array
    {
        $name = $user->name ?? $savedName;

        return $name === null ? null : [
            'id' => $user?->id,
            'name' => $name,
            'profile_photo_path' => $user?->profile_photo_path,
        ];
    }

    /**
     * An empty draft is still returned: it means the user started a reservation, and the resource
     * list then offers "Pridėti" instead of "Peržiūrėti".
     *
     * @return array{
     *     name: string|null, description: string|null, start_time: int|null, end_time: int|null,
     *     count: int, problemCount: int, expiresAt: string|null, ttlDays: int,
     *     items: list<array{
     *         id: int, resource_id: string, name: string|null, tenant_shortname: string|null,
     *         image_url: string|null, capacity: int, quantity: int, available: int|null,
     *         problem: 'removed'|'not_reservable'|'unavailable'|null
     *     }>
     * }|null
     */
    public static function cart(User $user): ?array
    {
        $draft = $user->reservationDraft()
            ->with(['items' => fn ($query) => $query->oldest('id'), 'items.resource.tenant:id,shortname', 'items.resource.media'])
            ->first();

        if ($draft === null) {
            return null;
        }

        $items = $draft->items->map(fn (ReservationDraftItem $item) => self::item($item, $draft))->values();

        return [
            'name' => $draft->name,
            'description' => $draft->description,
            'start_time' => $draft->start_time?->getTimestampMs(),
            'end_time' => $draft->end_time?->getTimestampMs(),
            'count' => $items->count(),
            'problemCount' => $items->whereNotNull('problem')->count(),
            'expiresAt' => $draft->updated_at?->copy()->addDays((int) config('vusa.reservation_draft_ttl_days'))->toIso8601String(),
            'ttlDays' => (int) config('vusa.reservation_draft_ttl_days'),
            'items' => $items->all(),
        ];
    }

    /**
     * Omit empty drafts on Pradžia so there is no link back to an untouched checkout.
     *
     * @return array{name: string|null, count: int, start_time: int|null, end_time: int|null}|null
     */
    public static function cartSummary(User $user): ?array
    {
        $draft = $user->reservationDraft()->withCount('items')->first();

        if ($draft === null || ($draft->items_count === 0 && ! filled($draft->name) && ! filled($draft->description))) {
            return null;
        }

        return [
            'name' => $draft->name,
            'count' => (int) $draft->items_count,
            'start_time' => $draft->start_time?->getTimestampMs(),
            'end_time' => $draft->end_time?->getTimestampMs(),
        ];
    }

    /**
     * @return array{
     *     id: int, resource_id: string, name: string|null, tenant_shortname: string|null,
     *     image_url: string|null, capacity: int, quantity: int, available: int|null,
     *     problem: 'removed'|'not_reservable'|'unavailable'|null
     * }
     */
    private static function item(ReservationDraftItem $item, ReservationDraft $draft): array
    {
        /** @var resource|null $resource */
        $resource = $item->resource;

        if ($resource === null || $resource->trashed()) {
            return [
                'id' => $item->id,
                'resource_id' => $item->resource_id,
                'name' => $resource?->name,
                'tenant_shortname' => $resource?->tenant->shortname,
                'image_url' => null,
                'capacity' => 0,
                'quantity' => $item->quantity,
                'available' => 0,
                'problem' => 'removed',
            ];
        }

        $available = $draft->hasPeriod()
            ? ResourceCapacityCalculator::available($resource, $draft->start_time, $draft->end_time)
            : null;

        $problem = match (true) {
            ! $resource->is_reservable || $resource->isArchived() => 'not_reservable',
            $available !== null && $item->quantity > $available => 'unavailable',
            $available === null && $item->quantity > $resource->capacity => 'unavailable',
            default => null,
        };

        return [
            'id' => $item->id,
            'resource_id' => $resource->id,
            'name' => $resource->name,
            'tenant_shortname' => $resource->tenant->shortname,
            'image_url' => $resource->imageData('images')['thumb'] ?? null,
            'capacity' => (int) $resource->capacity,
            'quantity' => $item->quantity,
            'available' => $available === null ? null : max(0, $available),
            'problem' => $problem,
        ];
    }
}
