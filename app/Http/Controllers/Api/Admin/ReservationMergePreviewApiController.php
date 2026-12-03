<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Reservations\ReservationMergeSelection;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\MergeReservationsRequest;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class ReservationMergePreviewApiController extends ApiController
{
    #[Authorize('viewList', Reservation::class)]
    public function __invoke(MergeReservationsRequest $request): JsonResponse
    {
        return $this->jsonSuccess(ReservationMergeSelection::resolve(
            $this->requireAuth($request),
            strtolower($request->validated('target_reservation_id')),
            array_map(strtolower(...), $request->validated('source_reservation_ids')),
        )->preview());
    }
}
