<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GetTenantsForUpserts;
use App\Actions\Media\AddImageMedia;
use App\Enums\ResponsibilityPurpose;
use App\Http\Controllers\AdminController;
use App\Http\Requests\StoreResourceRequest;
use App\Http\Requests\UpdateResourceRequest;
use App\Http\Traits\ArchivesRecords;
use App\Http\Traits\HandlesSoftDeletes;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\PostCreateRedirect;
use App\Services\Reservations\ReservationPresenter;
use App\Services\Reservations\ResourcePresenter;
use App\Services\ResourceCapacityCalculator;
use App\Services\ResponsibilityResolver;
use App\Support\StagingProtection;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ResourceController extends AdminController
{
    use ArchivesRecords, HandlesSoftDeletes;

    public function __construct(public Authorizer $authorizer) {}

    /**
     * The collection reads from Typesense (its scoped key carries the authorization), so the page
     * needs no rows from us.
     */
    #[Authorize('viewAny', Resource::class)]
    public function index()
    {
        return Inertia::render('Admin/Reservations/IndexResource', [
            'reservationCart' => ReservationPresenter::cart(request()->user()),
            'mainTenantId' => Tenant::main()?->id,
            'managedTenantIds' => app(ResponsibilityResolver::class)
                ->tenantIdsFor(request()->user(), ResponsibilityPurpose::ReservationHandling)
                ->all(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    #[Authorize('create', Resource::class)]
    public function create(Request $request)
    {
        return Inertia::render('Admin/Reservations/CreateResource', [
            'assignableTenants' => GetTenantsForUpserts::execute($request->user(), 'resources.create.padalinys', $this->authorizer),
            'categories' => ResourceCategory::all(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', Resource::class)]
    public function store(StoreResourceRequest $request, PostCreateRedirect $redirect)
    {
        $images = $request->validated('media') ?? [];

        if ($images !== []) {
            StagingProtection::ensureDiskIsWritable(config('media-library.disk_name'));
        }

        $resource = DB::transaction(function () use ($request, $images): Resource {
            $resource = new Resource;

            $resource->fill($request->safe()->except('media'));
            $resource->save();

            $resource = $resource->fresh();

            foreach ($images as $image) {
                app(AddImageMedia::class)->execute($resource, $image['file'], 'images');
            }

            $resource->afterImageMediaChanged('images');

            return $resource;
        });

        return redirect($redirect->url($request->user(), $resource, 'resources.show', 'view', 'resources.index'))
            ->with('success', $this->entityMessage('created', 'resource'));
    }

    /**
     * The resource record: what it is, whether it is free, who has it and when it is booked next.
     */
    #[Authorize('view', 'resource')]
    public function show(Resource $resource)
    {
        $user = request()->user();
        $now = now();

        $resource->load(['tenant:id,shortname', 'category', 'media']);

        $active = $resource->active_reservations()->with(['users', 'resources.tenant', ...Reservation::TENANT_RELATIONS])->orderByPivot('start_time')->get();

        $current = $active->filter(fn (Reservation $reservation) => $reservation->pivot->start_time?->lte($now));
        $visible = $current->filter(fn (Reservation $reservation) => $user->can('view', $reservation))
            ->map(function (Reservation $reservation) use ($resource): Reservation {
                $narrowed = clone $reservation;
                $items = $reservation->resources->where('pivot.id', $reservation->pivot->id)->values();
                $items->each(fn (Resource $item) => $item->setRelation('media', $resource->media));
                $narrowed->setRelation('resources', $items);

                return $narrowed;
            });
        $visibleRows = collect(ReservationPresenter::tableRows($visible, $user, $this->authorizer, includeUserEmails: false))->keyBy('id');

        $row = fn (Reservation $reservation): array => $this->reservationRow($reservation, $user, $now);

        return Inertia::render('Admin/Reservations/ShowResource', [
            'resource' => [
                'id' => $resource->id,
                'name' => $resource->name,
                'description' => $resource->description,
                'location' => $resource->location,
                'identifier' => $resource->identifier,
                'capacity' => (int) $resource->capacity,
                'is_reservable' => (bool) $resource->is_reservable,
                'is_archived' => $resource->isArchived(),
                'archived_at' => $resource->archived_at?->toJSON(),
                'tenant' => $resource->tenant->only(['id', 'shortname']),
                'category' => $resource->category?->name,
                'images' => $resource->getMedia('images')->map(fn ($image) => $image->getUrl())->values(),
                'images_media' => $resource->imageGallery('images'),
            ],
            'availableNow' => max(0, ResourceCapacityCalculator::available($resource, $now, $now->copy()->addMinute())),
            'currentLoans' => $current->map(fn (Reservation $reservation): array => $this->reservationRow(
                $reservation, $user, $now, $visibleRows->get($reservation->id),
            ))->values(),
            'upcoming' => $active->filter(fn (Reservation $reservation) => $reservation->pivot->start_time?->gt($now))->take(10)->map($row)->values(),
            'managers' => ResourcePresenter::managers($resource),
            'history' => Inertia::defer(fn () => $resource->reservations()
                ->with(['users', 'resources.tenant', ...Reservation::TENANT_RELATIONS])
                ->wherePivotIn('state', ['returned', 'rejected', 'cancelled'])
                ->orderByPivot('end_time', 'desc')
                ->limit(50)
                ->get()
                ->map($row)
                ->values()),
            'reservationCart' => ReservationPresenter::cart($user),
            'can' => [
                'update' => $user->can('update', $resource),
                'delete' => $user->can('delete', $resource),
                'unarchive' => $resource->isArchived() && $user->can('unarchive', $resource),
                'reserve' => $resource->is_reservable && ! $resource->isArchived() && $user->can('create', Reservation::class),
            ],
        ]);
    }

    /**
     * Someone else's reservation shows only its period and quantity: availability is public to
     * every admin user, the reservations behind it are not.
     *
     * @return array<string, mixed>
     */
    private function reservationRow(Reservation $reservation, User $user, Carbon $now, ?array $workRow = null): array
    {
        $visible = $user->can('view', $reservation);
        $state = (string) $reservation->pivot->state;
        $endTime = $reservation->pivot->end_time;

        return [
            'id' => (int) $reservation->pivot->id,
            'reservation_id' => $visible ? (string) $reservation->id : null,
            'name' => $visible ? $reservation->name : null,
            'href' => $visible ? route('reservations.show', $reservation->id) : null,
            'quantity' => (int) $reservation->pivot->quantity,
            'state' => $state,
            'start_time' => $reservation->pivot->start_time?->getTimestampMs(),
            'end_time' => $endTime?->getTimestampMs(),
            ...($visible && $workRow !== null ? ['reservation' => $workRow] : []),
            'overdue' => in_array($state, ['created', 'reserved', 'lent'], true) && $endTime?->lt($now) === true,
        ];
    }

    /**
     * Show the form for editing the specified resource.
     */
    #[Authorize('update', 'resource')]
    public function edit(Resource $resource)
    {
        $user = request()->user();
        $now = now();

        return Inertia::render('Admin/Reservations/EditResource', [
            // The full history lives on the resource page; the form only shows what is newest.
            'recentReservations' => $resource->reservations()
                ->with(['users', 'resources.tenant', ...Reservation::TENANT_RELATIONS])
                ->orderByPivot('start_time', 'desc')
                ->limit(5)
                ->get()
                ->map(fn (Reservation $reservation): array => $this->reservationRow($reservation, $user, $now))
                ->values(),
            'resource' => $resource->toFullArray()
                + ['media' => $resource->getMedia('images')->map(fn ($image) => [
                    'id' => $image->id,
                    'name' => $image->name,
                    'type' => $image->mime_type,
                    'status' => 'finished',
                    'url' => $image->getUrl(),
                ]),
                ],
            'assignableTenants' => GetTenantsForUpserts::execute($user, 'resources.update.padalinys', $this->authorizer),
            'categories' => ResourceCategory::all(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'resource')]
    public function update(UpdateResourceRequest $request, Resource $resource)
    {
        $images = $request->validated('media');
        $pendingImages = collect($images)
            ->filter(fn (array $image): bool => ($image['status'] ?? null) === 'pending' && isset($image['file']));

        if ($pendingImages->isNotEmpty()) {
            StagingProtection::ensureDiskIsWritable(config('media-library.disk_name'));
        }

        DB::transaction(function () use ($request, $resource, $images, $pendingImages): void {
            $resource->fill($request->safe()->except('media'));
            $resource->save();

            $removedImages = $images === null ? collect() : $resource->getMedia('images')
                ->whereNotIn('id', array_column($images, 'id'));

            foreach ($pendingImages as $image) {
                app(AddImageMedia::class)->execute($resource, $image['file'], 'images');
            }

            $removedImages->each->delete();

            $resource->afterImageMediaChanged('images');
        });

        return back()
            ->with('success', $this->entityMessage('updated', 'resource'));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'resource')]
    public function destroy(Resource $resource)
    {
        if ($refusal = $this->refuseDeletingHistory($resource)) {
            return $refusal;
        }

        $resource->delete();

        return redirect()->route('resources.index')
            ->with('info', $this->entityMessage('deleted', 'resource'));
    }

    /**
     * Restore the specified resource from storage.
     */
    #[Authorize('restore', 'resource')]
    public function restore(Resource $resource): RedirectResponse
    {
        return $this->restoreModel($resource, $this->entityMessage('restored', 'resource'));
    }

    #[Authorize('forceDelete', 'resource')]
    public function forceDelete(Resource $resource): RedirectResponse
    {
        return $this->forceDeleteModel($resource);
    }

    #[Authorize('archive', 'resource')]
    public function archive(Resource $resource): RedirectResponse
    {
        return $this->archiveModel($resource, 'resource', route('resources.edit', $resource), route('resources.show', $resource));
    }

    #[Authorize('unarchive', 'resource')]
    public function unarchive(Resource $resource): RedirectResponse
    {
        return $this->unarchiveModel($resource, 'resource');
    }
}
