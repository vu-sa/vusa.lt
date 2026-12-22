<?php

namespace App\Support\Reservations;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Eloquent\Builder;

/** Where an unfinished item's end time falls; the overview's queues, its numbers and the list's filter share it. */
enum ReservationItemPeriod: string
{
    case Open = 'open';
    case Late = 'late';
    case Stale = 'stale';

    /** Item states that still need someone: neither returned, rejected nor cancelled. */
    public const array IN_FLIGHT = ['created', 'reserved', 'lent'];

    /** Items that ended longer ago than this are cleanup rather than live work. */
    public const int STALE_AFTER_DAYS = 14;

    /** Closing an item this old is clearing out records, so nobody is told about it. */
    public static function isStale(?CarbonInterface $end): bool
    {
        return $end?->lt(now()->subDays(self::STALE_AFTER_DAYS)) ?? false;
    }

    /** @param  Builder  $items  A query or relation over `resources` joined with `reservation_resource`. */
    public function constrain(Builder $items): void
    {
        $end = 'reservation_resource.end_time';
        $staleCutoff = now()->subDays(self::STALE_AFTER_DAYS);

        $items->whereIn('reservation_resource.state', self::IN_FLIGHT);

        match ($this) {
            self::Open => $items->where(fn ($query) => $query->whereNull($end)->orWhere($end, '>=', now())),
            self::Late => $items->where($end, '<', now())->where($end, '>=', $staleCutoff),
            self::Stale => $items->where($end, '<', $staleCutoff),
        };
    }
}
