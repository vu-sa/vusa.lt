<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ApplyReservationIndexFilters;
use App\Actions\EnsureReservationCapacity;
use App\Actions\LoadReservationResourceApprovals;
use App\Actions\NotifyAffectedReservationDrafts;
use App\Actions\Reservations\MergeReservations;
use App\Events\RecordUpdated;
use App\Http\Controllers\AdminController;
use App\Http\Requests\AddReservationUsersRequest;
use App\Http\Requests\IndexReservationRequest;
use App\Http\Requests\MergeReservationsRequest;
use App\Http\Requests\ShowReservationRequest;
use App\Http\Requests\StoreReservationRequest;
use App\Http\Traits\HasTanstackTables;
use App\Models\Reservation;
use App\Notifications\AssignedToResourceNotification;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\Reservations\ReservationPresenter;
use App\Services\TanstackTableService;
use App\Support\LiveRecords;
use Closure;
use Illuminate\Broadcasting\PrivateChannel;
/* use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests; */
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\LiveProp;

class ReservationController extends AdminController
{
    use HasTanstackTables;

    public function __construct(public Authorizer $authorizer, private TanstackTableService $tableService)
    {
        /* $this->middleware([HandlePrecognitiveRequests::class])->only(['store', 'update']); */
    }

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewList', Reservation::class)]
    public function index(IndexReservationRequest $request)
    {
        $reservations = fn () => once(function () use ($request) {
            $query = Reservation::query()->with([...ReservationPresenter::EAGER_LOADS, ...Reservation::TENANT_RELATIONS, 'bookingItems']);

            $query = ApplyReservationIndexFilters::execute($query, $request, $request->user(), $this->authorizer);

            $searchableColumns = ['name', 'description'];

            $query = $this->applyTanstackFilters(
                $query,
                $request,
                $this->tableService,
                $searchableColumns,
            );

            return $query->paginate($request->getPerPage())
                ->withQueryString();
        });

        $managesResources = fn () => once(fn () => $this->authorizer
            ->tenants($request->user(), config('permission.resource_managership_indicating_permission'))
            ->isNotEmpty());

        return Inertia::render('Admin/Reservations/IndexReservation', [
            'reservations' => fn () => [
                'data' => ReservationPresenter::tableRows($reservations()->getCollection(), $request->user(), $this->authorizer, includeMergeAbilities: true),
                'meta' => [
                    'total' => $reservations()->total(),
                    'per_page' => $reservations()->perPage(),
                    'current_page' => $reservations()->currentPage(),
                    'last_page' => $reservations()->lastPage(),
                    'from' => $reservations()->firstItem(),
                    'to' => $reservations()->lastItem(),
                ],
            ],
            'filters' => $request->getFilters(...),
            'sorting' => $request->getSorting(...),
            'managesResources' => fn () => $managesResources(),
            'reservationCart' => fn () => ReservationPresenter::cart($request->user()),
            'onlyOwn' => fn () => ! $request->user()->can('viewAny', Reservation::class),
        ]);
    }

    #[Authorize('viewList', Reservation::class)]
    public function mergeReservations(MergeReservationsRequest $request, MergeReservations $merge): RedirectResponse
    {
        $merge->execute(
            $request->user(),
            strtolower($request->validated('target_reservation_id')),
            array_map(strtolower(...), $request->validated('source_reservation_ids')),
            $request->validated('description'),
            $request->validated('preview_token'),
        );

        return back()->with('success', __('messages.merged'));
    }

    public function redirectMerged(string $id): RedirectResponse
    {
        $targetId = DB::table('reservation_merge_redirects')->where('source_reservation_id', $id)
            ->value('target_reservation_id');
        abort_if($targetId === null, 404);

        $target = Reservation::query()->findOrFail($targetId);
        $this->authorize('view', $target);

        return to_route('reservations.show', $target);
    }

    /**
     * The checkout: the user's reservation cart with its name, description and period.
     */
    public function create()
    {
        $this->authorize('create', [Reservation::class, $this->authorizer]);

        return Inertia::render('Admin/Reservations/CreateReservation', [
            'reservationCart' => ReservationPresenter::cart(request()->user()),
            'defaultDateTimeRange' => [
                'start' => (int) now()->setTimeFromTimeString('09:00')->addDay()->format('Uv'),
                'end' => (int) now()->setTimeFromTimeString('17:00')->addDays(5)->format('Uv'),
            ],
        ]);
    }

    /**
     * Submitting the cart: capacity is checked under a row lock, and the draft is consumed with
     * the reservation so a failed check leaves it intact.
     */
    #[Authorize('create', Reservation::class)]
    public function store(StoreReservationRequest $request)
    {
        $this->authorize('create', [Reservation::class, $this->authorizer]);

        $reservation = DB::transaction(function () use ($request): Reservation {
            $reservation = new Reservation;

            $reservation->fill($request->safe()->only(['name', 'description', 'start_time', 'end_time']));

            EnsureReservationCapacity::execute($request->validated('resources'), $reservation->start_time, $reservation->end_time);

            $reservation->save();

            foreach ($request->validated('resources') as $resource) {
                $reservation->attachAudited(
                    'resources',
                    $resource['id'], [
                        'quantity' => $resource['quantity'],
                        'start_time' => $reservation->start_time,
                        'end_time' => $reservation->end_time,
                        'state' => 'created',
                    ]
                );
            }

            $reservation->attachAudited('users', auth()->id());

            $request->user()->reservationDraft()->delete();

            return $reservation;
        });

        NotifyAffectedReservationDrafts::execute($reservation);

        return redirect()->route('reservations.show', $reservation->id)->with('success', $this->entityMessage('created', 'reservation'));
    }

    /**
     * Display the specified resource.
     */
    #[Authorize('view', 'reservation')]
    public function show(ShowReservationRequest $request, Reservation $reservation)
    {
        $this->authorize('view', [Reservation::class, $reservation, $this->authorizer]);

        $dateTimeRange = [
            'start' => $request->validated('dateTimeRange.start') ?? $reservation->start_time,
            'end' => $request->validated('dateTimeRange.end') ?? $reservation->end_time,
        ];
        $exceptReservations = $request->exceptIds('except-reservations');
        $exceptResources = $request->exceptIds('except-resources');

        $user = $request->user();

        $loadReservation = fn () => once(function () use ($reservation): Reservation {
            $reservation->loadMissing('users:id,name,email,phone,profile_photo_path', 'resources.media', 'resources.tenant:id,shortname');
            LoadReservationResourceApprovals::execute([$reservation], ['approvals.user:id,name,profile_photo_path', 'approvals.revertedBy:id,name,profile_photo_path']);

            return $reservation;
        });
        $channel = new PrivateChannel(LiveRecords::channel('reservation', $reservation->id));
        $live = fn (Closure $prop): LiveProp => Inertia::live($prop, on: RecordUpdated::class, channel: $channel, throttle: LiveRecords::THROTTLE);

        return Inertia::render('Admin/Reservations/ShowReservation', [
            'commentsCount' => fn (): int => $reservation->comments()->notErased()->count(),
            'reservation' => $live(fn () => ReservationPresenter::record($loadReservation(), $user, $this->authorizer)),
            // The same payload the collection page reads, so a row's approve / reject / backtrack /
            // cancel flags cannot disagree with the list the user came from.
            'decisionTarget' => $live(fn () => ReservationPresenter::tableRows([$loadReservation()], $user, $this->authorizer)[0]),
            'can' => $live(fn () => [
                'update' => $user->can('update', $loadReservation()),
                'delete' => $user->can('delete', $loadReservation()),
                'addUsers' => $user->can('addUsers', $loadReservation()),
            ]),
            'allResources' => Inertia::optional(fn () => ReservationPresenter::availableResources(
                $dateTimeRange,
                $exceptReservations,
                $exceptResources,
            )),
        ]);
    }

    /**
     * A reservation is never edited as a whole. Its name and description are set
     * at creation, and everything else — resources, times, quantities — is changed
     * per resource through {@see ReservationResourceController::update()}. The
     * `edit` and `update` routes are therefore not registered.
     */

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Reservation $reservation)
    {
        DB::transaction(function () use ($reservation): void {
            $reservation->bookingItems()->orderBy('id')->lockForUpdate()->get();
            $locked = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            $this->authorize('delete', $locked);
            $locked->delete();
        }, attempts: 3);

        return back()->with('success', $this->entityMessage('deleted', 'reservation'));
    }

    // Authorized in AddReservationUsersRequest: the reservation receiving users.
    public function addUsers(AddReservationUsersRequest $request, Reservation $reservation)
    {
        DB::transaction(function () use ($request, $reservation): void {
            $locked = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            $this->authorize('addUsers', $locked);
            $oldUsers = $locked->users;

            $locked->auditRelationChange('users', fn () => $locked->users()->syncWithoutDetaching($request->validated('users')));

            $added = $locked->refresh()->users->diff($oldUsers);
            DB::afterCommit(fn () => Notification::send($added, AssignedToResourceNotification::fromModel($locked, $request->user())));
        }, attempts: 3);

        return back()->with('success', __('messages.users_attached_to_reservation'));
    }
}
