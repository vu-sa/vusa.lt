<?php

use App\Actions\LoadReservationResourceApprovals;
use App\Models\Pivots\ReservationResource;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Tenant;
use App\Services\ModelAuthorizer;
use App\Services\Reservations\ReservationPresenter;
use App\Services\ResourceCapacityCalculator;
use App\ValueObjects\TimeRange;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Carbon::setTestNow('2026-01-15 12:00:00');
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function makeCapacityTestResource(): Resource
{
    return Resource::factory()->for(Tenant::query()->firstOrFail())->create([
        'capacity' => 10,
        'is_reservable' => true,
    ]);
}

function reserveCapacityForTest(
    Resource $resource,
    string $start,
    string $end,
    int $quantity,
    string $state = 'reserved',
    ?Reservation $reservation = null,
): ReservationResource {
    $reservation ??= Reservation::factory()->create([
        'start_time' => $start,
        'end_time' => $end,
    ]);

    $pivot = new ReservationResource([
        'resource_id' => $resource->id,
        'reservation_id' => $reservation->id,
        'start_time' => $start,
        'end_time' => $end,
        'quantity' => $quantity,
        'state' => $state,
    ]);
    $pivot->saveQuietly();

    return $pivot;
}

test('capacity changes on the correct side of a reservation start and end', function (): void {
    $resource = makeCapacityTestResource();
    $calculator = new ResourceCapacityCalculator($resource);
    reserveCapacityForTest($resource, '2026-01-15 13:00:00', '2026-01-15 15:00:00', 3);

    expect($calculator->calculateCapacityAtTimeArray(Carbon::parse('2026-01-15 13:00:00')))
        ->toBe(['before' => 10, 'after' => 7])
        ->and($calculator->calculateCapacityAtTimeArray(Carbon::parse('2026-01-15 15:00:00')))->toBe(['before' => 7, 'after' => 10]);
});

test('adjacent reservations each count on their own side of the shared boundary', function (): void {
    $resource = makeCapacityTestResource();
    $calculator = new ResourceCapacityCalculator($resource);
    reserveCapacityForTest($resource, '2026-01-15 13:00:00', '2026-01-15 14:00:00', 2);
    reserveCapacityForTest($resource, '2026-01-15 14:00:00', '2026-01-15 15:00:00', 5);

    expect($calculator->calculateCapacityAtTimeArray(Carbon::parse('2026-01-15 14:00:00')))
        ->toBe(['before' => 8, 'after' => 5]);
});

test('capacity counts each active state in strict mode and ignores it once elapsed in flexible mode', function (string $state, int $strictCapacity): void {
    $resource = makeCapacityTestResource();
    $calculator = new ResourceCapacityCalculator($resource);
    reserveCapacityForTest($resource, '2026-01-15 09:00:00', '2026-01-15 11:00:00', 3, $state);
    $time = Carbon::parse('2026-01-15 10:00:00');

    expect($calculator->calculateCapacityAtTimeArray($time, ignoreTimeEndedActive: false))
        ->toBe(['before' => $strictCapacity, 'after' => $strictCapacity])
        ->and($calculator->calculateCapacityAtTimeArray($time, ignoreTimeEndedActive: true))->toBe(['before' => 10, 'after' => 10]);
})->with([
    'created' => ['created', 7],
    'reserved' => ['reserved', 7],
    'lent' => ['lent', 7],
    'cancelled' => ['cancelled', 10],
]);

test('reservation exceptions apply to listed resources and a pivot exception removes only that line', function (): void {
    $resource = makeCapacityTestResource();
    $calculator = new ResourceCapacityCalculator($resource);
    $reservation = Reservation::factory()->create([
        'start_time' => '2026-01-15 13:00:00',
        'end_time' => '2026-01-15 18:00:00',
    ]);
    $excludedPivot = reserveCapacityForTest($resource, '2026-01-15 13:00:00', '2026-01-15 16:00:00', 2, reservation: $reservation);
    $retainedPivot = reserveCapacityForTest($resource, '2026-01-15 14:00:00', '2026-01-15 17:00:00', 3, reservation: $reservation);
    $otherPivot = reserveCapacityForTest($resource, '2026-01-15 15:00:00', '2026-01-15 18:00:00', 1);
    $time = Carbon::parse('2026-01-15 15:30:00');

    expect($calculator->calculateCapacityAtTimeArray($time, exceptReservations: [$reservation->id]))
        ->toBe(['before' => 4, 'after' => 4])
        ->and($calculator->calculateCapacityAtTimeArray($time, exceptResources: [$resource->id]))->toBe(['before' => 4, 'after' => 4])
        ->and($calculator->calculateCapacityAtTimeArray($time, exceptReservations: [$reservation->id], exceptResources: [$resource->id]))->toBe(['before' => 9, 'after' => 9])
        ->and($calculator->calculateCapacityAtTimeArray($time, excludedReservationResourceId: $excludedPivot->id))->toBe(['before' => 6, 'after' => 6]);

    $range = new TimeRange('2026-01-15 12:00:00', '2026-01-15 19:00:00');
    $timeline = $calculator->getCapacityTimeline($range, exceptReservations: [$reservation->id], exceptResources: [$resource->id]);
    expect(array_keys($timeline))->toBe([
        $range->getStartTimestampMs(),
        $otherPivot->start_time->getTimestampMs(),
        $otherPivot->end_time->getTimestampMs(),
        $range->getEndTimestampMs(),
    ]);

    $timeline = $calculator->getCapacityTimeline($range, excludedReservationResourceId: $excludedPivot->id);
    expect(array_keys($timeline))->toBe([
        $range->getStartTimestampMs(),
        $retainedPivot->start_time->getTimestampMs(),
        $otherPivot->start_time->getTimestampMs(),
        $retainedPivot->end_time->getTimestampMs(),
        $otherPivot->end_time->getTimestampMs(),
        $range->getEndTimestampMs(),
    ]);
});

test('the timeline sums overlapping quantities and keeps reservation details in both modes', function (
    bool $ignoreTimeEndedActive,
    int $capacityDuringElapsedReservation,
    int $capacityDuringOverlap,
): void {
    $resource = makeCapacityTestResource();
    $calculator = new ResourceCapacityCalculator($resource);
    $range = new TimeRange('2026-01-15 08:00:00', '2026-01-15 13:00:00');
    $elapsedStart = Carbon::parse('2026-01-15 09:00:00');
    $elapsedEnd = Carbon::parse('2026-01-15 11:00:00');
    $otherStart = Carbon::parse('2026-01-15 10:00:00');
    $otherEnd = Carbon::parse('2026-01-15 12:00:00');

    $elapsed = Reservation::factory()->create([
        'name' => 'Workshop',
        'description' => 'Recording equipment',
        'start_time' => '2026-01-15 08:30:00',
        'end_time' => '2026-01-15 11:30:00',
    ]);
    $other = Reservation::factory()->create([
        'name' => 'Presentation',
        'description' => null,
        'start_time' => '2026-01-15 10:00:00',
        'end_time' => '2026-01-15 12:00:00',
    ]);
    reserveCapacityForTest($resource, '2026-01-15 09:00:00', '2026-01-15 11:00:00', 3, reservation: $elapsed);
    reserveCapacityForTest($resource, '2026-01-15 10:00:00', '2026-01-15 12:00:00', 4, reservation: $other);

    $elapsedPayload = [
        'id' => $elapsed->id,
        'name' => 'Workshop',
        'description' => 'Recording equipment',
        'start_time' => $elapsed->start_time,
        'end_time' => $elapsed->end_time,
    ];
    $otherPayload = [
        'id' => $other->id,
        'name' => 'Presentation',
        'description' => null,
        'start_time' => $other->start_time,
        'end_time' => $other->end_time,
    ];
    $expected = [
        $range->getStartTimestampMs() => ['before' => 10, 'after' => 10],
        $elapsedStart->getTimestampMs() => [
            'before' => 10, 'after' => $capacityDuringElapsedReservation, 'reservation' => $elapsedPayload, 'start' => true,
        ],
        $otherStart->getTimestampMs() => [
            'before' => $capacityDuringElapsedReservation, 'after' => $capacityDuringOverlap, 'reservation' => $otherPayload, 'start' => true,
        ],
        $elapsedEnd->getTimestampMs() => [
            'before' => $capacityDuringOverlap, 'after' => 6, 'reservation' => $elapsedPayload, 'end' => true,
        ],
        $otherEnd->getTimestampMs() => [
            'before' => 6, 'after' => 10, 'reservation' => $otherPayload, 'end' => true,
        ],
        $range->getEndTimestampMs() => ['before' => 10, 'after' => 10],
    ];

    $timeline = $calculator->getCapacityTimeline($range, ignoreTimeEndedActive: $ignoreTimeEndedActive);

    expect(array_keys($timeline))->toBe(array_keys($expected))
        ->and($timeline)->toEqual($expected)
        ->and($calculator->findLowestCapacity($timeline))->toBe($capacityDuringOverlap)
        ->and($calculator->findTimeEndedActiveReservations($range)->modelKeys())->toBe([$elapsed->id]);
})->with([
    'strict' => [false, 7, 3],
    'flexible' => [true, 10, 6],
]);

test('the resource clamps its timeline to the requested range and takes the minimum within the requested period', function (): void {
    $resource = makeCapacityTestResource();
    reserveCapacityForTest($resource, '2026-01-15 07:00:00', '2026-01-15 14:00:00', 2);
    reserveCapacityForTest($resource, '2026-01-15 07:30:00', '2026-01-15 08:00:00', 6);
    reserveCapacityForTest($resource, '2026-01-15 13:00:00', '2026-01-15 15:00:00', 1);
    $start = Carbon::parse('2026-01-15 08:00:00');
    $end = Carbon::parse('2026-01-15 13:00:00');

    $timeline = $resource->getCapacityAtDateTimeRange($start, $end);

    expect($timeline)->toBe([
        $start->getTimestampMs() => ['before' => 2, 'after' => 8],
        $end->getTimestampMs() => ['before' => 8, 'after' => 7],
    ])
        ->and($resource->lowestCapacityAtDateTimeRange($timeline))->toBe(8);
});

test('the record batches the capacity check and measures each item over its own period', function (): void {
    $resource = makeCapacityTestResource();
    $anotherResource = makeCapacityTestResource();
    $reservation = Reservation::factory()->create([
        'start_time' => '2026-01-15 13:00:00', 'end_time' => '2026-01-15 14:00:00',
    ]);
    $first = reserveCapacityForTest($resource, '2026-01-15 13:00:00', '2026-01-15 14:00:00', 4, reservation: $reservation);
    $second = reserveCapacityForTest($resource, '2026-01-15 16:00:00', '2026-01-15 17:00:00', 7, reservation: $reservation);
    $third = reserveCapacityForTest($anotherResource, '2026-01-15 15:00:00', '2026-01-15 16:00:00', 2, reservation: $reservation);
    reserveCapacityForTest($resource, '2026-01-15 16:30:00', '2026-01-15 17:30:00', 5);

    $user = makeUser($resource->tenant);
    $reservation->users()->attach($user);
    $reservation->load('resources.tenant', 'resources.media', 'users');
    LoadReservationResourceApprovals::execute([$reservation], ['approvals.user', 'approvals.revertedBy']);

    DB::flushQueryLog();
    DB::enableQueryLog();
    try {
        $record = ReservationPresenter::record($reservation, $user, app(ModelAuthorizer::class));
        $capacityQueries = collect(DB::getQueryLog())->filter(fn (array $query) => str_contains($query['query'], 'pivot_start_time')
            && str_contains($query['query'], ' <= '));
        expect($capacityQueries)->toHaveCount(1);
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    expect(collect($record['resources'])->pluck('lowestCapacityAtDateTimeRange', 'pivot.id')->all())
        ->toEqual([$first->id => 6, $second->id => -2, $third->id => 8]);
});

test('all resources share one overlap query and apply exclusions only to selected resources', function (): void {
    $excluded = makeCapacityTestResource();
    $included = makeCapacityTestResource();
    $reservation = Reservation::factory()->create([
        'start_time' => '2026-01-15 13:00:00',
        'end_time' => '2026-01-15 15:00:00',
    ]);
    reserveCapacityForTest($excluded, '2026-01-15 13:00:00', '2026-01-15 15:00:00', 3, reservation: $reservation);
    reserveCapacityForTest($included, '2026-01-15 13:00:00', '2026-01-15 15:00:00', 4, reservation: $reservation);

    DB::flushQueryLog();
    DB::enableQueryLog();
    try {
        $rows = collect(ReservationPresenter::availableResources([
            'start' => '2026-01-15 12:00:00',
            'end' => '2026-01-15 16:00:00',
        ], [$reservation->id], [$excluded->id]))->keyBy('id');
        $overlapQueries = collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'reservation_resource'));
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    expect($overlapQueries)->toHaveCount(1)
        ->and($rows[$excluded->id]['lowestCapacityAtDateTimeRange'])->toBe(10)
        ->and($rows[$included->id]['lowestCapacityAtDateTimeRange'])->toBe(6);
});

test('timeline query count stays constant from one reservation to six', function (): void {
    $resource = makeCapacityTestResource();
    $calculator = new ResourceCapacityCalculator($resource);
    $range = new TimeRange('2026-01-15 12:00:00', '2026-01-15 20:00:00');
    $start = Carbon::parse('2026-01-15 13:00:00');
    reserveCapacityForTest($resource, $start->toDateTimeString(), $start->copy()->addMinutes(30)->toDateTimeString(), 1);

    $queryCount = function (int $expectedPoints) use ($calculator, $range): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $timeline = $calculator->getCapacityTimeline($range, ignoreTimeEndedActive: true);
            expect($timeline)->toHaveCount($expectedPoints);

            return count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    };

    $smallCount = $queryCount(4);

    for ($hour = 1; $hour <= 5; $hour++) {
        $reservationStart = $start->copy()->addHours($hour);
        reserveCapacityForTest(
            $resource,
            $reservationStart->toDateTimeString(),
            $reservationStart->copy()->addMinutes(30)->toDateTimeString(),
            1,
        );
    }

    expect($smallCount)->toBe(1)
        ->and($queryCount(14))->toBe($smallCount);
});

test('timestamp-based availability uses the same Vilnius booking period as checkout', function (): void {
    $originalTimezone = date_default_timezone_get();
    date_default_timezone_set('Europe/Vilnius');

    try {
        $resource = makeCapacityTestResource();
        reserveCapacityForTest($resource, '2026-07-14 14:00:00', '2026-07-14 16:00:00', 8);
        $at = fn (string $time): int => Carbon::parse("2026-07-14T{$time}+03:00")->getTimestampMs();

        $calculator = new ResourceCapacityCalculator($resource);
        $before = $calculator->summarizeAvailability(new TimeRange($at('12:00:00'), $at('14:00:00')));
        $overlap = $calculator->summarizeAvailability(new TimeRange($at('13:00:00'), $at('15:00:00')));
        $after = $calculator->summarizeAvailability(new TimeRange($at('16:00:00'), $at('17:00:00')));

        expect([$before['strict'], $overlap['strict'], $after['strict']])->toBe([10, 2, 10]);
    } finally {
        date_default_timezone_set($originalTimezone);
    }
});

test('a UTC range keeps SQL second precision and counts local pivots at interior points', function (): void {
    $originalTimezone = date_default_timezone_get();
    date_default_timezone_set('Europe/Vilnius');

    try {
        $resource = makeCapacityTestResource();
        $calculator = new ResourceCapacityCalculator($resource);
        reserveCapacityForTest($resource, '2026-01-15 09:30:00', '2026-01-15 11:00:00', 2);
        reserveCapacityForTest($resource, '2026-01-15 10:30:00', '2026-01-15 11:30:00', 3);
        $range = new TimeRange('2026-01-15T08:00:00.500Z', '2026-01-15T09:30:00.500Z');
        $interior = Carbon::parse('2026-01-15 11:00:00')->getTimestampMs();

        $timeline = $calculator->getCapacityTimeline($range);

        expect(array_keys($timeline))->toBe([$range->getStartTimestampMs(), $interior, $range->getEndTimestampMs()])
            ->and($timeline[$interior])->toMatchArray(['before' => 5, 'after' => 7, 'end' => true])
            ->and($timeline[$range->getEndTimestampMs()])->toBe(['before' => 10, 'after' => 8]);
    } finally {
        date_default_timezone_set($originalTimezone);
    }
});
