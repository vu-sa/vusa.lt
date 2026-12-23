<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\Reservations\ReservationPresenter;
use App\Support\Reservations\ReservationItemPeriod;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ReservationsDashboardController extends AdminController
{
    private const int LIST_SIZE = 6;

    public function __construct(
        public Authorizer $authorizer,
    ) {}

    public function reservations(): Response
    {
        $user = User::query()->find(Auth::id()) ?? abort(404);

        $managedTenantIds = $this->authorizer
            ->tenants($user, config('permission.resource_managership_indicating_permission'))
            ->pluck('id');

        // Counts and equipment categories stay on first paint; operational queues defer together.
        return Inertia::render('Admin/Dashboard/ShowReservations', [
            'managesResources' => $managedTenantIds->isNotEmpty(),
            'reservationCart' => ReservationPresenter::cart($user),
            'browseCategories' => ReservationPresenter::browseCategories(),
            'counts' => [
                'takeBack' => $this->administered($managedTenantIds, 'takeBack')->count(),
                'lateReturns' => $this->lateReturns($managedTenantIds)->count(),
                'approve' => $this->administered($managedTenantIds, 'approve')->count(),
                'handOver' => $this->administered($managedTenantIds, 'handOver')->count(),
                'close' => $this->administered($managedTenantIds, 'close')->count(),
                'mine' => $this->mine($user)->count(),
            ],
            'takeBack' => Inertia::defer(fn () => $this->queue($managedTenantIds, 'takeBack', $user), 'secondary'),
            'approve' => Inertia::defer(fn () => $this->queue($managedTenantIds, 'approve', $user), 'secondary'),
            'handOver' => Inertia::defer(fn () => $this->queue($managedTenantIds, 'handOver', $user), 'secondary'),
            'close' => Inertia::defer(fn () => $this->queue($managedTenantIds, 'close', $user), 'secondary'),
            'myUpcoming' => Inertia::defer(fn () => ReservationPresenter::tableRows(
                $this->mine($user)
                    ->orderByRaw('CASE WHEN end_time >= ? THEN 0 ELSE 1 END', [now()->subDays(ReservationItemPeriod::STALE_AFTER_DAYS)])
                    ->orderBy('start_time')
                    ->with(ReservationPresenter::EAGER_LOADS)
                    ->take(self::LIST_SIZE)
                    ->get(),
                $user,
                $this->authorizer,
            ), 'secondary'),
        ]);
    }

    /**
     * A queue's first rows. Each row holds only the queue's own items, so a bulk decision on it
     * cannot reach items the queue does not show, and is ordered by those items' dates.
     *
     * @param  Collection<int, int|string>  $managedTenantIds
     * @param  'takeBack'|'approve'|'handOver'|'close'  $queue
     * @return list<array<string, mixed>>
     */
    private function queue(Collection $managedTenantIds, string $queue, User $user): array
    {
        $items = $this->administeredItems($managedTenantIds, $queue);
        $query = $this->administered($managedTenantIds, $queue)
            ->with(['resources' => $items, ...ReservationPresenter::EAGER_LOADS]);

        match ($queue) {
            'approve', 'handOver' => $query
                ->withMin(['resources as step_at' => $items], 'reservation_resource.start_time')
                ->orderBy('step_at'),
            // Long-lost loans stay listed, but below the ones someone can still act on this week.
            'takeBack' => $query
                ->withMin(['resources as step_at' => $items], 'reservation_resource.end_time')
                ->withMax(['resources as last_step_at' => $items], 'reservation_resource.end_time')
                ->orderByRaw('CASE WHEN last_step_at < ? THEN 1 ELSE 0 END', [now()->subDays(ReservationItemPeriod::STALE_AFTER_DAYS)])
                ->orderBy('step_at'),
            'close' => $query
                ->withMax(['resources as step_at' => $items], 'reservation_resource.end_time')
                ->orderByDesc('step_at'),
        };

        return ReservationPresenter::tableRows($query->take(self::LIST_SIZE)->get(), $user, $this->authorizer);
    }

    /**
     * Reservations holding an item in the queue that belongs to a tenant the user manages.
     *
     * @param  Collection<int, int|string>  $managedTenantIds
     * @param  'takeBack'|'approve'|'handOver'|'close'  $queue
     * @return Builder<Reservation>
     */
    private function administered(Collection $managedTenantIds, string $queue): Builder
    {
        return Reservation::query()->whereHas('resources', $this->administeredItems($managedTenantIds, $queue));
    }

    /**
     * Every unfinished item is in exactly one queue. Only a lent item can be late to return; one
     * whose time passed without being handed out needs closing instead.
     *
     * @param  Collection<int, int|string>  $managedTenantIds
     * @param  'takeBack'|'approve'|'handOver'|'close'  $queue
     */
    private function administeredItems(Collection $managedTenantIds, string $queue): Closure
    {
        return function ($items) use ($managedTenantIds, $queue): void {
            $items->whereIn('resources.tenant_id', $managedTenantIds);

            match ($queue) {
                'takeBack' => $items->where('reservation_resource.state', 'lent'),
                'approve' => ReservationItemPeriod::Open->constrain($items->where('reservation_resource.state', 'created')),
                'handOver' => ReservationItemPeriod::Open->constrain($items->where('reservation_resource.state', 'reserved')),
                'close' => $items->whereIn('reservation_resource.state', ['created', 'reserved'])
                    ->where('reservation_resource.end_time', '<', now()),
            };
        };
    }

    /**
     * @param  Collection<int, int|string>  $managedTenantIds
     * @return Builder<Reservation>
     */
    private function lateReturns(Collection $managedTenantIds): Builder
    {
        return Reservation::query()->whereHas('resources', function ($items) use ($managedTenantIds): void {
            $this->administeredItems($managedTenantIds, 'takeBack')($items);
            $items->where('reservation_resource.end_time', '<', now());
        });
    }

    /** @return Builder<Reservation> */
    private function mine(User $user): Builder
    {
        return Reservation::query()
            ->whereHas('users', fn ($users) => $users->where('users.id', $user->id))
            ->whereHas('resources', fn ($resources) => $resources->whereIn('reservation_resource.state', ReservationItemPeriod::IN_FLIGHT));
    }
}
