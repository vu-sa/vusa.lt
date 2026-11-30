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
                'waitingForMe' => $this->administered($managedTenantIds, ['created'], ReservationItemPeriod::Open)->count(),
                'readyForPickup' => $this->administered($managedTenantIds, ['reserved'], ReservationItemPeriod::Open)->count(),
                'lentOut' => $this->administered($managedTenantIds, ['lent'])->count(),
                'activeLoans' => $this->administered($managedTenantIds, ['reserved', 'lent'], ReservationItemPeriod::Open)->count(),
                'overdue' => $this->administered($managedTenantIds, ReservationItemPeriod::IN_FLIGHT, ReservationItemPeriod::Late)->count(),
                'cleanup' => $this->administered($managedTenantIds, ReservationItemPeriod::IN_FLIGHT, ReservationItemPeriod::Stale)->count(),
                'mine' => $this->mine($user)->count(),
                'myOverdue' => $this->mine($user, overdue: true)->count(),
            ],
            'overdueForMe' => Inertia::defer(fn () => $this->queue(
                $managedTenantIds, ReservationItemPeriod::IN_FLIGHT, ReservationItemPeriod::Late, $user,
            ), 'secondary'),
            'waitingForMe' => Inertia::defer(fn () => $this->queue(
                $managedTenantIds, ['created'], ReservationItemPeriod::Open, $user,
            ), 'secondary'),
            'activeLoansForMe' => Inertia::defer(fn () => $this->queue(
                $managedTenantIds, ['reserved', 'lent'], ReservationItemPeriod::Open, $user,
            ), 'secondary'),
            'cleanupForMe' => Inertia::defer(fn () => $this->queue(
                $managedTenantIds, ReservationItemPeriod::IN_FLIGHT, ReservationItemPeriod::Stale, $user,
            ), 'secondary'),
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
     * cannot reach items the queue does not show.
     *
     * @param  Collection<int, int|string>  $managedTenantIds
     * @param  list<string>  $states
     * @return list<array<string, mixed>>
     */
    private function queue(Collection $managedTenantIds, array $states, ReservationItemPeriod $period, User $user): array
    {
        return ReservationPresenter::tableRows(
            $this->administered($managedTenantIds, $states, $period)
                ->with(['resources' => $this->administeredItems($managedTenantIds, $states, $period), ...ReservationPresenter::EAGER_LOADS])
                ->orderBy($period === ReservationItemPeriod::Open ? 'start_time' : 'end_time', $period === ReservationItemPeriod::Open ? 'asc' : 'desc')
                ->take(self::LIST_SIZE)
                ->get(),
            $user,
            $this->authorizer,
        );
    }

    /**
     * Reservations holding an item, in one of the states, that belongs to a tenant the user manages.
     *
     * @param  Collection<int, int|string>  $managedTenantIds
     * @param  list<string>  $states
     * @return Builder<Reservation>
     */
    private function administered(Collection $managedTenantIds, array $states, ?ReservationItemPeriod $period = null): Builder
    {
        return Reservation::query()->whereHas('resources', $this->administeredItems($managedTenantIds, $states, $period));
    }

    /**
     * @param  Collection<int, int|string>  $managedTenantIds
     * @param  list<string>  $states
     */
    private function administeredItems(Collection $managedTenantIds, array $states, ?ReservationItemPeriod $period): Closure
    {
        return function ($items) use ($managedTenantIds, $states, $period): void {
            $items->whereIn('resources.tenant_id', $managedTenantIds)
                ->whereIn('reservation_resource.state', $states);

            $period?->constrain($items);
        };
    }

    /** @return Builder<Reservation> */
    private function mine(User $user, bool $overdue = false): Builder
    {
        return Reservation::query()
            ->whereHas('users', fn ($users) => $users->where('users.id', $user->id))
            ->whereHas('resources', function ($resources) use ($overdue): void {
                $resources->whereIn('reservation_resource.state', ReservationItemPeriod::IN_FLIGHT);

                if ($overdue) {
                    $resources->where('reservation_resource.end_time', '<', now());
                }
            });
    }
}
