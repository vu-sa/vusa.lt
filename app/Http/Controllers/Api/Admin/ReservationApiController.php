<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\ApplyReservationIndexFilters;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\IndexReservationRequest;
use App\Http\Traits\HasTanstackTables;
use App\Models\Reservation;
use App\Services\ModelAuthorizer;
use App\Services\Reservations\ReservationPresenter;
use App\Services\TanstackTableService;
use App\Support\CollectionFacetCounts;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class ReservationApiController extends ApiController
{
    use HasTanstackTables;

    public function __construct(private TanstackTableService $tableService, private ModelAuthorizer $authorizer) {}

    #[Authorize('viewList', Reservation::class)]
    public function index(IndexReservationRequest $request): JsonResponse
    {
        $query = fn (IndexReservationRequest $request) => $this->applyTanstackFilters(
            ApplyReservationIndexFilters::execute(
                Reservation::query()->with([...ReservationPresenter::EAGER_LOADS, ...Reservation::TENANT_RELATIONS, 'bookingItems']),
                $request,
                $request->user(),
                $this->authorizer,
            ),
            $request,
            $this->tableService,
            ['name', 'description'],
        );
        $reservations = $query($request)->paginate($request->getPerPage());

        return $this->jsonSuccess([
            'items' => ReservationPresenter::tableRows($reservations->getCollection(), $request->user(), $this->authorizer, includeMergeAbilities: true),
            'total' => $reservations->total(),
            'per_page' => $reservations->perPage(),
            'current_page' => $reservations->currentPage(),
            'last_page' => $reservations->lastPage(),
            'facets' => CollectionFacetCounts::forRequest($request, ['scope', 'state', 'overdue', 'period'], $query),
        ]);
    }
}
