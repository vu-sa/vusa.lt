<?php

use App\Models\Pivots\ReservationResource;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Tasks\Enums\ActionType;
use App\Tasks\Synchronizers\ReservationReviewTaskSynchronizer;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\AssertionFailedError;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\Support\Scenarios\ScenarioClock;

pest()->use(RefreshDatabase::class);

/*
 * Random but repeatable reservation traffic through the real routes. The rules below are written out
 * again on purpose: asking ResourceCapacityCalculator or the state machine would only compare the app with itself.
 *
 * SIMULATION_SEED and SIMULATION_STEPS control longer runs (tests/README.md "Simulations").
 */

const HOLDS_STOCK = ['created', 'reserved', 'lent'];
const NEXT_STATE = ['created' => 'reserved', 'reserved' => 'lent', 'lent' => 'returned'];
const PREVIOUS_STATE = ['reserved' => 'created', 'lent' => 'reserved', 'returned' => 'lent'];

/** @return array<int, array<string, mixed>> Every item as stored, by id. */
function itemSnapshot(): array
{
    return ReservationResource::query()->orderBy('id')->toBase()
        ->get(['id', 'reservation_id', 'resource_id', 'state', 'quantity', 'start_time', 'end_time', 'returned_at'])
        ->mapWithKeys(fn (object $row): array => [$row->id => (array) $row])->all();
}

/** The most units held at once in [start, end). A booking whose end has passed holds nothing, returned or not. */
function peakUse(array $items, string $resourceId, string $start, string $end, ?int $except = null): int
{
    $now = now()->toDateTimeString();
    $holding = array_filter($items, fn (array $item): bool => $item['resource_id'] === $resourceId && $item['id'] !== $except
        && in_array($item['state'], HOLDS_STOCK, true) && $item['end_time'] >= $now);
    $moments = [$start, ...array_filter(array_column($holding, 'start_time'), fn (string $at): bool => $at > $start && $at < $end)];

    return max(array_map(fn (string $at): int => array_sum(array_column(
        array_filter($holding, fn (array $item): bool => $item['start_time'] <= $at && $item['end_time'] > $at), 'quantity',
    )), $moments));
}

function wasAccepted(TestResponse $response): bool
{
    if ($response->isForbidden()) {
        return false;
    }
    $response->assertRedirect();

    return ! session()->has('error') && ! session()->has('errors');
}

/** @param  array<int, array<string, mixed>>  $items */
function assertReservationRules(array $items, array $capacities): void
{
    $openTasks = Task::query()->where('action_type', ActionType::Approval)->whereNull('completed_at')->get()
        ->countBy(fn (Task $task) => $task->metadata['reservation_resource_id'] ?? 'none')->all();

    foreach ($capacities as $resourceId => $capacity) {
        expect(peakUse($items, $resourceId, now()->toDateTimeString(), '9999-12-31 00:00:00'))
            ->toBeLessThanOrEqual($capacity, "More than {$capacity} units are booked from now on");
    }
    foreach ($items as $id => $item) {
        expect($item['returned_at'] !== null)->toBe($item['state'] === 'returned', "Item {$id} is {$item['state']} with returned_at ".json_encode($item['returned_at']))
            ->and($openTasks[$id] ?? 0)->toBe($item['state'] === 'created' && $item['end_time'] >= now()->toDateTimeString() ? 1 : 0, "Open approval tasks for item {$id}, which is {$item['state']}");
    }
    expect(array_diff_key($openTasks, $items))->toBeEmpty();
}

test('random reservation traffic never breaks the booking rules', function (): void {
    $seed = (int) (getenv('SIMULATION_SEED') ?: 2027);
    $steps = (int) (getenv('SIMULATION_STEPS') ?: 150);
    $random = new Randomizer(new Mt19937($seed));
    $pick = fn (array $options): mixed => $options[$random->getInt(0, count($options) - 1)];

    // Starts just before the clocks change, so bookings cross it.
    $this->travelTo('2027-03-26 09:00:00');
    $tenant = Tenant::query()->firstOrFail();
    $manager = makeTenantUserWithRole(ResponsibilitySeeder::RESERVATIONS, $tenant);
    $reps = [makeUser($tenant), makeUser($tenant)];
    $resources = collect([1, 2, 5])->map(fn (int $capacity) => Resource::factory()->for($tenant)
        ->create(['capacity' => $capacity, 'is_reservable' => true]));
    $capacities = $resources->pluck('capacity', 'id')->all();
    $log = [];
    $seen = [];

    $period = function () use ($random): array {
        $start = now()->startOfHour()->addHours($random->getInt(-6, 96));

        return [$start, $start->copy()->addHours($random->getInt(1, 60))];
    };
    $decide = fn (User $as, array $item, string $decision, string $expected, ?int $quantity = null) => asUser($as)
        ->post(route('approvals.store'), array_filter([
            'approvable_type' => 'reservation_resource', 'approvable_id' => (string) $item['id'],
            'decision' => $decision, 'expected_state' => $expected, 'quantity' => $quantity,
        ], fn ($value): bool => $value !== null));

    for ($step = 1; $step <= $steps; $step++) {
        $before = itemSnapshot();
        // Recent items mostly, so stories run to the end instead of piling up.
        $recent = array_values(array_slice($before, -12, null, true));
        $action = $recent === [] ? 'book' : $pick(['book', 'book', 'book', 'edit', 'approve', 'approve', 'approve', 'approve', 'reject', 'cancel', 'undo', 'wait', 'wait']);
        $item = $recent === [] ? null : $pick($recent);
        $actor = $pick([$manager, $manager, $manager, ...$reps]);
        $isManager = $actor->is($manager);
        $isOwner = $item !== null && Reservation::query()->findOrFail($item['reservation_id'])->users()->whereKey($actor->id)->exists();
        $change = null; // What the item should look like afterwards; null when nothing may change.
        $response = null;
        ScenarioClock::startFreshRequest();
        session()->forget(['error', 'errors', 'success']);

        if ($action === 'wait') {
            $hours = $random->getInt(1, 30);
            $this->travelTo(now()->addHours($hours));
            app(ReservationReviewTaskSynchronizer::class)->reconcileAll(); // The nightly run.
            $log[] = "#{$step} wait {$hours} h → ".now()->toDateTimeString();
        } elseif ($action === 'book') {
            $resource = $pick($resources->all());
            $quantity = $random->getInt(1, $resource->capacity + 1);
            [$start, $end] = $period();
            $fits = $quantity <= $resource->capacity - peakUse($before, $resource->id, $start->toDateTimeString(), $end->toDateTimeString());
            $change = $fits ? ['state' => 'created', 'quantity' => $quantity] : null;
            $response = asUser($actor)->post(route('reservations.store'), [
                'name' => "Simuliacija {$step}", 'description' => 'Simuliacija',
                'start_time' => $start->getTimestampMs(), 'end_time' => $end->getTimestampMs(),
                'resources' => [['id' => $resource->id, 'quantity' => $quantity]],
            ]);
            $log[] = "#{$step} book {$quantity}/{$resource->capacity} {$start} – {$end}";
        } elseif ($action === 'edit') {
            $quantity = $random->getInt(1, $capacities[$item['resource_id']] + 1);
            [$start, $end] = $period();
            $fits = $quantity <= $capacities[$item['resource_id']] - peakUse($before, $item['resource_id'], $start->toDateTimeString(), $end->toDateTimeString(), $item['id']);
            $change = $fits && $item['state'] === 'created' && ($isManager || $isOwner)
                ? ['quantity' => $quantity, 'start_time' => $start->toDateTimeString(), 'end_time' => $end->toDateTimeString()] : null;
            $response = asUser($actor)->patch(route('reservationResources.update', $item['id']), [
                'resource_id' => $item['resource_id'], 'quantity' => $quantity,
                'start_time' => $start->getTimestampMs(), 'end_time' => $end->getTimestampMs(),
            ]);
        } elseif ($action === 'undo') {
            $fits = $item['state'] !== 'returned' || $item['quantity'] <= $capacities[$item['resource_id']]
                - peakUse($before, $item['resource_id'], $item['start_time'], $item['end_time'], $item['id']);
            $change = $isManager && isset(PREVIOUS_STATE[$item['state']]) && $fits
                ? ['state' => PREVIOUS_STATE[$item['state']], 'returned_at' => null] : null;
            $response = asUser($actor)->post(route('approvals.backtrack'), [
                'approvable_type' => 'reservation_resource', 'approvable_ids' => [(string) $item['id']],
                'expected_states' => [$item['id'] => $item['state']],
            ]);
        } else {
            // Now and then the page was open while someone else moved the item on.
            $expected = $random->getInt(1, 8) === 1 ? $pick(['created', 'reserved', 'lent', 'returned']) : $item['state'];
            $fresh = $expected === $item['state'];

            if ($action === 'approve') {
                $quantity = $isManager && $random->getInt(1, 4) === 1 ? $random->getInt(1, $item['quantity'] + 1) : null;
                $may = $isManager || ($isOwner && $item['state'] === 'reserved');
                $tooLate = $item['state'] === 'created' && Carbon::parse($item['end_time'])->isPast();
                $change = $fresh && $may && ! $tooLate && isset(NEXT_STATE[$item['state']]) && ($quantity ?? 1) <= $item['quantity']
                    ? ['state' => NEXT_STATE[$item['state']], 'quantity' => $quantity ?? $item['quantity']] : null;
                $response = $decide($actor, $item, 'approved', $expected, $quantity);
            } elseif ($action === 'reject') {
                $change = $fresh && $isManager && $item['state'] === 'created' ? ['state' => 'rejected'] : null;
                $response = $decide($actor, $item, 'rejected', $expected);
            } else {
                $change = $fresh && ($isManager || $isOwner) && in_array($item['state'], ['created', 'reserved'], true) ? ['state' => 'cancelled'] : null;
                $response = $decide($actor, $item, 'cancelled', $expected);
            }
        }

        if (! in_array($action, ['wait', 'book'], true)) {
            $who = $isManager ? 'manager' : ($isOwner ? 'owner' : 'other rep');
            $log[] = "#{$step} {$action} item {$item['id']} ({$item['state']}) by {$who}, expecting ".($change === null ? 'refusal' : json_encode($change));
        }

        try {
            $after = itemSnapshot();

            if ($response !== null) {
                $accepted = wasAccepted($response);
                expect($accepted)->toBe($change !== null, $accepted ? 'Accepted, but the rules say no' : 'Refused, but the rules say yes');
                $seen[$action.($accepted ? ':accepted' : ':refused')] = true;
            }

            $touched = $action === 'book' && $change !== null ? array_key_last($after) : ($item['id'] ?? null);
            expect(array_diff_key($after, [$touched => true]))->toBe(array_diff_key($before, [$touched => true]), 'Another item changed');

            if ($change === null) {
                expect($after)->toBe($before, 'A refused action changed something');
            } else {
                expect(array_intersect_key($after[$touched], $change))->toEqual($change);
            }

            assertReservationRules($after, $capacities);
        } catch (Throwable $failure) {
            throw new AssertionFailedError("Seed {$seed}, step {$step} at ".now()->toDateTimeString().": {$failure->getMessage()}\n".implode("\n", array_slice($log, -12)), previous: $failure);
        }
    }

    // A run that never got to try something proves nothing about it.
    if ($steps >= 150) {
        expect(array_keys($seen))->toContain('book:accepted', 'book:refused', 'edit:accepted', 'edit:refused',
            'approve:accepted', 'approve:refused', 'reject:accepted', 'cancel:accepted', 'undo:accepted', 'undo:refused');
    }
});
