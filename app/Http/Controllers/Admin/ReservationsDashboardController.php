<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\Reservations\ReservationPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ReservationsDashboardController extends AdminController
{
    /** Item states that still need someone: neither returned, rejected nor cancelled. */
    private const array IN_FLIGHT = ['created', 'reserved', 'lent'];

    private const int LIST_SIZE = 6;

    public function __construct(
        public Authorizer $authorizer,
    ) {}

    public function reservations()
    {
        $user = User::query()->find(Auth::id()) ?? abort(404);

        $managedTenantIds = $this->authorizer
            ->tenants($user, config('permission.resource_managership_indicating_permission'))
            ->pluck('id');

        $managesResources = $managedTenantIds->isNotEmpty();

        // Counts and equipment categories stay on first paint; operational queues defer together.
        return Inertia::render('Admin/Dashboard/ShowReservations', [
            'managesResources' => $managesResources,
            'reservationCart' => ReservationPresenter::cart($user),
            'browseCategories' => ReservationPresenter::browseCategories(),
            'counts' => [
                'waitingForMe' => $managesResources ? $this->administered($managedTenantIds, ['created'])->count() : 0,
                'readyForPickup' => $managesResources ? $this->administered($managedTenantIds, ['reserved'])->count() : 0,
                'lentOut' => $managesResources ? $this->administered($managedTenantIds, ['lent'])->count() : 0,
                'overdue' => $managesResources ? $this->administered($managedTenantIds, self::IN_FLIGHT, overdue: true)->count() : 0,
                'mine' => $this->mine($user, self::IN_FLIGHT)->count(),
                'myOverdue' => $this->mine($user, self::IN_FLIGHT, overdue: true)->count(),
            ],
            'overdueForMe' => Inertia::defer(fn () => $managesResources
                ? ReservationPresenter::tableRows(
                    $this->administered($managedTenantIds, self::IN_FLIGHT, overdue: true)
                        ->orderBy('end_time')
                        ->with(ReservationPresenter::EAGER_LOADS)
                        ->take(self::LIST_SIZE)
                        ->get(),
                    $user,
                    $this->authorizer,
                )
                : [], 'secondary'),
            'waitingForMe' => Inertia::defer(fn () => $managesResources
                ? ReservationPresenter::tableRows(
                    $this->administered($managedTenantIds, ['created'])
                        ->orderBy('start_time')
                        ->with(ReservationPresenter::EAGER_LOADS)
                        ->take(self::LIST_SIZE)
                        ->get(),
                    $user,
                    $this->authorizer,
                )
                : [], 'secondary'),
            'activeLoansForMe' => Inertia::defer(fn () => $managesResources
                ? ReservationPresenter::tableRows(
                    $this->administeredActiveLoans($managedTenantIds)
                        ->orderBy('start_time')
                        ->with(ReservationPresenter::EAGER_LOADS)
                        ->take(self::LIST_SIZE)
                        ->get(),
                    $user,
                    $this->authorizer,
                )
                : [], 'secondary'),
            'myUpcoming' => Inertia::defer(fn () => ReservationPresenter::tableRows(
                $this->mine($user, self::IN_FLIGHT)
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
     * Approved or currently lent reservations that are not yet overdue, so they do not repeat in `overdueForMe`.
     *
     * @param  Collection<int, int|string>  $managedTenantIds
     * @return Builder<Reservation>
     */
    private function administeredActiveLoans(Collection $managedTenantIds): Builder
    {
        return $this->administered($managedTenantIds, ['reserved', 'lent'])
            ->whereDoesntHave('resources', function ($resources) use ($managedTenantIds): void {
                $resources->whereIn('resources.tenant_id', $managedTenantIds)
                    ->whereIn('reservation_resource.state', self::IN_FLIGHT)
                    ->where('reservation_resource.end_time', '<', now());
            });
    }

    /**
     * Reservations holding an item, in one of the states, that belongs to a tenant the user manages.
     *
     * @param  Collection<int, int|string>  $managedTenantIds
     * @param  list<string>  $states
     * @return Builder<Reservation>
     */
    private function administered(Collection $managedTenantIds, array $states, bool $overdue = false): Builder
    {
        return Reservation::query()->whereHas('resources', function ($resources) use ($managedTenantIds, $states, $overdue): void {
            $resources->whereIn('resources.tenant_id', $managedTenantIds)
                ->whereIn('reservation_resource.state', $states);

            if ($overdue) {
                $resources->where('reservation_resource.end_time', '<', now());
            }
        });
    }

    /**
     * @param  list<string>  $states
     * @return Builder<Reservation>
     */
    private function mine(User $user, array $states, bool $overdue = false): Builder
    {
        return Reservation::query()
            ->whereHas('users', fn ($users) => $users->where('users.id', $user->id))
            ->whereHas('resources', function ($resources) use ($states, $overdue): void {
                $resources->whereIn('reservation_resource.state', $states);

                if ($overdue) {
                    $resources->where('reservation_resource.end_time', '<', now());
                }
            });
    }
}
