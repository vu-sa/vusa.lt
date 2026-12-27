<?php

/**
 * Tests for ReservationTaskSubscriber.
 *
 * @see ReservationTaskSubscriber
 */

use App\Models\Pivots\ReservationResource;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\TaskAutoCompletedNotification;
use App\States\ReservationResource\Created;
use App\States\ReservationResource\Lent;
use App\States\ReservationResource\Reserved;
use App\States\ReservationResource\Returned;
use App\Support\MorphMap;
use App\Tasks\Enums\ActionType;
use App\Tasks\Handlers\ReservationTaskHandler;
use App\Tasks\Subscribers\ReservationTaskSubscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Notification::fake();
    config(['queue.default' => 'sync']);
});

test('repopulating reservation tasks uses the latest pickup time and preserves the return time', function (): void {
    $this->travelTo('2026-12-27 08:00:00');
    $tenant = Tenant::query()->firstOrFail();
    $reservation = Reservation::factory()->create([
        'start_time' => today()->addDays(3)->setTime(10, 30),
        'end_time' => today()->addDays(5)->setTime(16, 45),
    ]);
    $reservation->users()->attach(User::factory()->create());
    foreach ([[Reserved::$name, 0], [Reserved::$name, 2], [Lent::$name, 0]] as [$state, $pickupHoursLater]) {
        $resource = Resource::factory()->for($tenant)->create();
        $reservation->resources()->attach($resource, [
            'quantity' => 1,
            'start_time' => $reservation->start_time->copy()->addHours($pickupHoursLater),
            'end_time' => $reservation->end_time,
            'state' => $state,
        ]);
    }

    $this->artisan('tasks:repopulate', ['model' => 'reservation'])->assertSuccessful();

    expect($reservation->tasks()->where('action_type', ActionType::Pickup)->sole()->due_date->toDateTimeString())
        ->toBe('2026-12-30 12:30:00')
        ->and($reservation->tasks()->where('action_type', ActionType::Return)->sole()->due_date->toDateTimeString())
        ->toBe($reservation->end_time->toDateTimeString());
});

test('repopulating creates no task for an item that ended long ago, only for one still late', function (string $state): void {
    $resource = Resource::factory()->for(Tenant::query()->firstOrFail())->create();
    [$stale, $late] = array_map(function (int $endedDaysAgo) use ($resource, $state): Reservation {
        $period = ['start_time' => now()->subDays($endedDaysAgo + 2), 'end_time' => now()->subDays($endedDaysAgo)];
        $reservation = Reservation::factory()->create($period);
        $reservation->users()->attach(User::factory()->create());
        $reservation->resources()->attach($resource, ['quantity' => 1, 'state' => $state, ...$period]);

        return $reservation;
    }, [15, 3]);

    $this->artisan('tasks:repopulate', ['model' => 'reservation'])->assertSuccessful();

    $actions = [ActionType::Pickup, ActionType::Return];
    expect($stale->tasks()->whereIn('action_type', $actions)->exists())->toBeFalse()
        ->and($late->tasks()->whereIn('action_type', $actions)->count())->toBe(1);
})->with([Reserved::$name, Lent::$name]);

describe('ReservationTaskSubscriber', function (): void {
    describe('pickup task creation', function (): void {
        test('creates pickup task when resource transitions to Reserved state', function (): void {
            $tenant = Tenant::query()->first()
                ?? Tenant::factory()->create();

            $user = User::factory()->create();
            $category = ResourceCategory::factory()->create();
            $resource = Resource::factory()->create([
                'tenant_id' => $tenant->id,
                'resource_category_id' => $category->id,
            ]);

            $reservation = Reservation::factory()->create([
                'start_time' => now()->addDays(3),
                'end_time' => now()->addDays(5),
            ]);
            $reservation->users()->attach($user->id);
            $reservation->resources()->attach($resource->id, [
                'quantity' => 1,
                'start_time' => $reservation->start_time,
                'end_time' => $reservation->end_time,
                'state' => 'created',
            ]);

            $reservationResource = ReservationResource::query()
                ->where('reservation_id', $reservation->id)
                ->where('resource_id', $resource->id)
                ->first();

            // Transition to Reserved state (triggers pickup task)
            $reservationResource->state->transitionTo(Reserved::class);

            $pickupTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Reservation::class))
                ->where('taskable_id', $reservation->id)
                ->where('action_type', ActionType::Pickup)
                ->first();

            expect($pickupTask)->not->toBeNull()
                ->and($pickupTask->users)->toHaveCount(1)
                ->and($pickupTask->completed_at)->toBeNull();
        });

        test('does not create duplicate pickup task for same reservation', function (): void {
            $tenant = Tenant::query()->first()
                ?? Tenant::factory()->create();

            $user = User::factory()->create();
            $category = ResourceCategory::factory()->create();

            // Create two resources
            $resource1 = Resource::factory()->create([
                'tenant_id' => $tenant->id,
                'resource_category_id' => $category->id,
            ]);
            $resource2 = Resource::factory()->create([
                'tenant_id' => $tenant->id,
                'resource_category_id' => $category->id,
            ]);

            $reservation = Reservation::factory()->create([
                'start_time' => now()->addDays(3),
                'end_time' => now()->addDays(5),
            ]);
            $reservation->users()->attach($user->id);

            // Attach both resources
            $reservation->resources()->attach($resource1->id, [
                'quantity' => 1,
                'start_time' => $reservation->start_time,
                'end_time' => $reservation->end_time,
                'state' => 'created',
            ]);
            $reservation->resources()->attach($resource2->id, [
                'quantity' => 1,
                'start_time' => $reservation->start_time,
                'end_time' => $reservation->end_time,
                'state' => 'created',
            ]);

            $reservationResource1 = ReservationResource::query()
                ->where('reservation_id', $reservation->id)
                ->where('resource_id', $resource1->id)
                ->first();

            $reservationResource2 = ReservationResource::query()
                ->where('reservation_id', $reservation->id)
                ->where('resource_id', $resource2->id)
                ->first();

            // Transition both to Reserved
            $reservationResource1->state->transitionTo(Reserved::class);
            $reservationResource2->state->transitionTo(Reserved::class);

            $pickupTaskCount = Task::query()
                ->where('taskable_type', MorphMap::alias(Reservation::class))
                ->where('taskable_id', $reservation->id)
                ->where('action_type', ActionType::Pickup)
                ->count();

            expect($pickupTaskCount)->toBe(1);
        });
    });

    describe('pickup task progress', function (): void {
        test('auto-completes pickup task when resource transitions to Lent', function (): void {
            $tenant = Tenant::query()->first()
                ?? Tenant::factory()->create();

            $user = User::factory()->create();
            $category = ResourceCategory::factory()->create();
            $resource = Resource::factory()->create([
                'tenant_id' => $tenant->id,
                'resource_category_id' => $category->id,
                'name' => 'Projector',
            ]);

            $reservation = Reservation::factory()->create([
                'start_time' => now()->addDays(3),
                'end_time' => now()->addDays(5),
            ]);
            $reservation->users()->attach($user->id);
            $reservation->resources()->attach($resource->id, [
                'quantity' => 1,
                'start_time' => $reservation->start_time,
                'end_time' => $reservation->end_time,
                'state' => 'created',
            ]);

            $reservationResource = ReservationResource::query()
                ->where('reservation_id', $reservation->id)
                ->where('resource_id', $resource->id)
                ->first();

            // First transition to Reserved (creates pickup task)
            $reservationResource->state->transitionTo(Reserved::class);

            $pickupTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Reservation::class))
                ->where('taskable_id', $reservation->id)
                ->where('action_type', ActionType::Pickup)
                ->first();

            expect($pickupTask)->not->toBeNull()
                ->and($pickupTask->completed_at)->toBeNull();

            // Then transition to Lent (increments progress and completes task since only 1 item)
            $reservationResource->refresh();
            $reservationResource->state->transitionTo(Lent::class);

            $pickupTask->refresh();

            expect($pickupTask->completed_at)->not->toBeNull();
            Notification::assertSentTo($user, TaskAutoCompletedNotification::class);
        });
    });

    describe('return task creation', function (): void {
        test('creates return task when resource transitions to Lent state', function (): void {
            $tenant = Tenant::query()->first()
                ?? Tenant::factory()->create();

            $user = User::factory()->create();
            $category = ResourceCategory::factory()->create();
            $resource = Resource::factory()->create([
                'tenant_id' => $tenant->id,
                'resource_category_id' => $category->id,
            ]);

            $reservation = Reservation::factory()->create([
                'start_time' => now()->addDays(3),
                'end_time' => now()->addDays(5),
            ]);
            $reservation->users()->attach($user->id);
            $reservation->resources()->attach($resource->id, [
                'quantity' => 1,
                'start_time' => $reservation->start_time,
                'end_time' => $reservation->end_time,
                'state' => Reserved::$name,
            ]);

            $reservationResource = ReservationResource::query()
                ->where('reservation_id', $reservation->id)
                ->where('resource_id', $resource->id)
                ->first();

            // Transition to Lent (triggers return task creation)
            $reservationResource->state->transitionTo(Lent::class);

            $returnTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Reservation::class))
                ->where('taskable_id', $reservation->id)
                ->where('action_type', ActionType::Return)
                ->first();

            expect($returnTask)->not->toBeNull()
                ->and($returnTask->completed_at)->toBeNull();
        });
    });

    describe('return task progress', function (): void {
        test('auto-completes return task when resource transitions through full flow', function (): void {
            $tenant = Tenant::query()->first()
                ?? Tenant::factory()->create();

            $user = User::factory()->create();
            $category = ResourceCategory::factory()->create();
            $resource = Resource::factory()->create([
                'tenant_id' => $tenant->id,
                'resource_category_id' => $category->id,
                'name' => 'Projector',
            ]);

            $reservation = Reservation::factory()->create([
                'start_time' => now()->subDays(1),
                'end_time' => now()->addDays(1),
            ]);
            $reservation->users()->attach($user->id);
            $reservation->resources()->attach($resource->id, [
                'quantity' => 1,
                'start_time' => $reservation->start_time,
                'end_time' => $reservation->end_time,
                'state' => 'created',
            ]);

            $reservationResource = ReservationResource::query()
                ->where('reservation_id', $reservation->id)
                ->where('resource_id', $resource->id)
                ->first();

            // Go through full flow: Created → Reserved → Lent (creates return task) → Returned
            $reservationResource->state->transitionTo(Reserved::class);
            $reservationResource->refresh();
            $reservationResource->state->transitionTo(Lent::class);

            $returnTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Reservation::class))
                ->where('taskable_id', $reservation->id)
                ->where('action_type', ActionType::Return)
                ->first();

            expect($returnTask)->not->toBeNull()
                ->and($returnTask->completed_at)->toBeNull();

            // Now transition to Returned (completes the return task)
            $reservationResource->refresh();
            $reservationResource->state->transitionTo(Returned::class);

            $returnTask->refresh();

            expect($returnTask->completed_at)->not->toBeNull();
            Notification::assertSentTo($user, TaskAutoCompletedNotification::class);
        });
    });

    test('live sync and repopulation both use the latest pickup start_time', function (): void {
        $tenant = Tenant::query()->firstOrFail();
        $user = User::factory()->create();
        $earlierStart = today()->addDays(2)->setTime(9, 0);
        $laterStart = today()->addDays(4)->setTime(14, 0);
        $earlierEnd = today()->addDays(5)->setTime(12, 0);
        $laterEnd = today()->addDays(6)->setTime(18, 0);

        $liveReservation = Reservation::factory()->create(['start_time' => $earlierStart, 'end_time' => $laterEnd]);
        $liveReservation->users()->attach($user);
        foreach ([[$earlierStart, $earlierEnd], [$laterStart, $laterEnd]] as [$start, $end]) {
            $resource = Resource::factory()->for($tenant)->create();
            $liveReservation->resources()->attach($resource, [
                'quantity' => 1,
                'start_time' => $start,
                'end_time' => $end,
                'state' => Created::$name,
            ]);
        }

        foreach (ReservationResource::query()->where('reservation_id', $liveReservation->id)->get() as $pivot) {
            $pivot->state->transitionTo(Reserved::class);
        }

        $livePickup = $liveReservation->tasks()->where('action_type', ActionType::Pickup)->sole();
        expect($livePickup->due_date->toDateTimeString())->toBe($laterStart->toDateTimeString());

        $repopReservation = Reservation::factory()->create(['start_time' => $earlierStart, 'end_time' => $laterEnd]);
        $repopReservation->users()->attach($user);
        foreach ([[$earlierStart, $earlierEnd], [$laterStart, $laterEnd]] as [$start, $end]) {
            $resource = Resource::factory()->for($tenant)->create();
            $repopReservation->resources()->attach($resource, [
                'quantity' => 1,
                'start_time' => $start,
                'end_time' => $end,
                'state' => Reserved::$name,
            ]);
        }

        $this->artisan('tasks:repopulate', ['model' => 'reservation'])->assertSuccessful();

        $repopPickup = $repopReservation->tasks()->where('action_type', ActionType::Pickup)->sole();
        expect($repopPickup->due_date->toDateTimeString())->toBe($laterStart->toDateTimeString())
            ->and($repopPickup->metadata['items_total'])->toBe(2);
    });

    test('ReservationTaskHandler rejects non-reservation action types', function (): void {
        $reservation = Reservation::factory()->create();

        expect(fn () => app(ReservationTaskHandler::class)->findExistingTask($reservation, ActionType::Manual))
            ->toThrow(InvalidArgumentException::class);
    });

    test('reopens and resynchronizes tasks when lifecycle steps move backwards', function (): void {
        $tenant = Tenant::query()->first() ?? Tenant::factory()->create();
        $user = User::factory()->create();
        $resource = Resource::factory()->create([
            'tenant_id' => $tenant->id,
            'resource_category_id' => ResourceCategory::factory()->create()->id,
        ]);
        $reservation = Reservation::factory()->create();
        $reservation->users()->attach($user);
        $reservation->resources()->attach($resource, [
            'quantity' => 1,
            'start_time' => $reservation->start_time,
            'end_time' => $reservation->end_time,
            'state' => Created::$name,
        ]);
        $pivot = ReservationResource::query()->where('reservation_id', $reservation->id)->firstOrFail();

        $pivot->state->transitionTo(Reserved::class);
        $pivot->refresh()->state->transitionTo(Lent::class);
        $pivot->refresh()->state->transitionTo(Returned::class);

        $pickupTask = Task::query()->whereMorphedTo('taskable', $reservation)
            ->where('action_type', ActionType::Pickup)->firstOrFail();
        $returnTask = Task::query()->whereMorphedTo('taskable', $reservation)
            ->where('action_type', ActionType::Return)->firstOrFail();

        expect($pickupTask->completed_at)->not->toBeNull()
            ->and($returnTask->completed_at)->not->toBeNull();

        $pivot->refresh()->state->transitionTo(Lent::class);
        $returnTask->refresh();

        expect($returnTask->completed_at)->toBeNull()
            ->and($returnTask->metadata)->toMatchArray(['items_total' => 1, 'items_completed' => 0])
            ->and($returnTask->users()->whereKey($user->id)->exists())->toBeTrue();

        $pivot->refresh()->state->transitionTo(Reserved::class);
        $pickupTask->refresh();

        expect($pickupTask->completed_at)->toBeNull()
            ->and($pickupTask->metadata)->toMatchArray(['items_total' => 1, 'items_completed' => 0]);
    });
});
