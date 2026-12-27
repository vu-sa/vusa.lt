<?php

namespace App\Jobs;

use App\Tasks\Synchronizers\ReservationReviewTaskSynchronizer;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

class ReconcileReservationReviews implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 300;

    public function handle(ReservationReviewTaskSynchronizer $synchronizer): void
    {
        throw_unless($synchronizer->reconcileAll(), RuntimeException::class, 'Some reservations could not be reconciled; each error is in the log.');
    }
}
