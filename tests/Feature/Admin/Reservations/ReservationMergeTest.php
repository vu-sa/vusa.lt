<?php

use App\Events\RecordUpdated;
use App\Events\ReservationResourceCreated;
use App\Models\Approval;
use App\Models\Comment;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ResourceCapacityCalculator;
use App\Tasks\Enums\ActionType;
use App\Tasks\Synchronizers\ReservationReviewTaskSynchronizer;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->actor = User::factory()->create();
    $this->target = Reservation::factory()->hasAttached($this->actor)->create(['name' => 'Keep equipment booking']);
    $this->source = Reservation::factory()->hasAttached($this->actor)->create(['name' => 'Merge equipment booking']);
    $this->payload = [
        'target_reservation_id' => $this->target->id,
        'source_reservation_ids' => [$this->source->id],
    ];
});

it('moves intact bookings, comments, tasks and participants, then redirects the old URL', function (): void {
    $participant = User::factory()->create(['name' => 'Source Participant']);
    $this->source->users()->attach($participant);
    $this->actor->givePermissionTo('reservations.delete.*');
    $resource = Resource::factory()->create(['capacity' => 10]);
    $start = now()->addDay()->startOfHour();
    $end = $start->copy()->addHours(2);
    Event::fake([ReservationResourceCreated::class, RecordUpdated::class]);
    $existing = $this->target->bookingItems()->create(['resource_id' => $resource->id, 'start_time' => $start, 'end_time' => $end, 'state' => 'reserved']);
    $moved = $this->source->bookingItems()->create(['resource_id' => $resource->id, 'start_time' => $start, 'end_time' => $end->copy()->addHour(), 'state' => 'lent', 'quantity' => 2]);
    $approval = Approval::factory()->for($moved, 'approvable')->create(['decision' => 'approved']);
    $comment = Comment::factory()->for($this->source, 'commentable')->create();
    $manual = Task::factory()->for($this->source, 'taskable')->create(['action_type' => ActionType::Manual]);
    $completed = Task::factory()->for($this->source, 'taskable')->create(['action_type' => ActionType::Pickup, 'completed_at' => now()->subDay()]);
    $olderPickup = Task::factory()->for($this->target, 'taskable')->create([
        'action_type' => ActionType::Pickup, 'completed_at' => null, 'created_at' => now()->subHour(),
    ]);
    $newerPickup = Task::factory()->for($this->source, 'taskable')->create([
        'action_type' => ActionType::Pickup, 'completed_at' => null,
    ]);
    $available = ResourceCapacityCalculator::available($resource, $start, $end);

    $preview = asUser($this->actor)->postJson(route('api.v1.admin.reservations.mergePreview'), $this->payload)
        ->assertOk()->assertJsonPath('data.records.0.gains', ['Source Participant'])->json('data.preview_token');

    $this->from(route('reservations.index'))->post(route('reservations.mergeReservations'), [
        ...$this->payload,
        'description' => 'Updated pickup instructions',
        'preview_token' => $preview,
    ])->assertRedirect(route('reservations.index'))->assertSessionHas('success');

    expect($this->target->fresh()->description)->toBe('Updated pickup instructions')
        ->and($this->target->fresh()->start_time->equalTo($start))->toBeTrue()
        ->and($this->target->fresh()->end_time->equalTo($end->copy()->addHour()))->toBeTrue()
        ->and($moved->fresh()->reservation_id)->toBe($this->target->id)
        ->and($moved->fresh()->state->getValue())->toBe('lent')
        ->and($moved->fresh()->quantity)->toBe(2)
        ->and($existing->fresh()->state->getValue())->toBe('reserved')
        ->and($approval->fresh()->approvable_id)->toEqual($moved->id)
        ->and($comment->fresh()->commentable_id)->toBe($this->target->id)
        ->and($manual->fresh()->taskable_id)->toBe($this->target->id)
        ->and($completed->fresh()->taskable_id)->toBe($this->target->id)
        ->and($completed->fresh()->completed_at->equalTo($completed->completed_at))->toBeTrue()
        ->and($olderPickup->fresh()->cancelled_at)->not->toBeNull()
        ->and($newerPickup->fresh()->completed_at)->toBeNull()
        ->and($newerPickup->fresh()->metadata)->toBe(['items_total' => 2, 'items_completed' => 1])
        ->and($newerPickup->users()->count())->toBe(2)
        ->and($this->target->users()->count())->toBe(2)
        ->and(ResourceCapacityCalculator::available($resource, $start, $end))->toBe($available);
    $this->assertModelMissing($this->source);

    Event::assertDispatchedTimes(RecordUpdated::class, 2);
    foreach ([$this->target, $this->source] as $reservation) {
        Event::assertDispatched(RecordUpdated::class, fn (RecordUpdated $event) => $event->broadcastOn()->name === "private-records.reservation.{$reservation->id}");
    }

    asUser($participant)->get(route('reservations.show', $this->source))->assertRedirect(route('reservations.show', $this->target));
    asUser(User::factory()->create())->get(route('reservations.show', $this->source))->assertForbidden();
});

it('keeps participants whose account is in the trash', function (bool $alreadyParticipates): void {
    $deleted = User::factory()->create(['name' => 'Deleted Participant']);
    $this->source->users()->attach($deleted);
    if ($alreadyParticipates) {
        $this->target->users()->attach($deleted);
    }
    $task = Task::factory()->for($this->source, 'taskable')->create(['action_type' => ActionType::Pickup, 'completed_at' => null]);
    $deleted->delete();

    $preview = asUser($this->actor)->postJson(route('api.v1.admin.reservations.mergePreview'), $this->payload)
        ->assertOk()
        ->assertJsonPath('data.records.0.gains', [])
        ->json('data');
    expect(collect($preview['participants'])->firstWhere('name', 'Deleted Participant'))->toMatchArray(['name' => 'Deleted Participant', 'deleted' => true]);

    $this->post(route('reservations.mergeReservations'), [...$this->payload, 'preview_token' => $preview['preview_token']])
        ->assertSessionHas('success');

    expect($task->users()->withTrashed()->whereKey($deleted->id)->exists())->toBeFalse();
    $deleted->restore();
    expect($this->target->users()->whereKey($deleted->id)->count())->toBe(1);
})->with(['only in the merged reservation' => false, 'in both' => true]);

it('rejects a stale preview without moving records', function (): void {
    $token = asUser($this->actor)->postJson(route('api.v1.admin.reservations.mergePreview'), $this->payload)
        ->assertOk()->json('data.preview_token');
    $this->source->users()->attach(User::factory()->create());

    $this->post(route('reservations.mergeReservations'), [...$this->payload, 'preview_token' => $token])
        ->assertSessionHasErrors('preview_token');

    $this->assertModelExists($this->source);
    expect(DB::table('reservation_merge_redirects')->count())->toBe(0);
});

it('limits candidates and previews to permitted records', function (): void {
    $foreign = Reservation::factory()->create(['name' => 'Foreign equipment booking']);

    asUser($this->actor)->getJson(route('api.v1.admin.mergeCandidates.index', [
        'type' => 'reservations', 'source_ids' => [$this->source->id], 'query' => 'equipment booking',
    ]))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->target->id);

    $this->postJson(route('api.v1.admin.reservations.mergePreview'), [
        ...$this->payload, 'target_reservation_id' => $foreign->id,
    ])->assertForbidden();
    $this->post(route('reservations.mergeReservations'), [
        ...$this->payload, 'source_reservation_ids' => [$foreign->id], 'preview_token' => str_repeat('0', 64),
    ])->assertForbidden();
});

it('redirects straight to the final reservation after a second merge', function (): void {
    $final = Reservation::factory()->hasAttached($this->actor)->create();
    asUser($this->actor);

    foreach ([$this->payload, ['target_reservation_id' => $final->id, 'source_reservation_ids' => [$this->target->id]]] as $payload) {
        $token = $this->postJson(route('api.v1.admin.reservations.mergePreview'), $payload)->assertOk()->json('data.preview_token');
        $this->post(route('reservations.mergeReservations'), [...$payload, 'preview_token' => $token])->assertSessionHas('success');
    }

    $this->get(route('reservations.show', $this->source))->assertRedirect(route('reservations.show', $final));
    $this->delete(route('reservations.destroy', $this->source))->assertNotFound();
});

it('rolls back the merge if task reconciliation fails', function (): void {
    $preview = asUser($this->actor)->postJson(route('api.v1.admin.reservations.mergePreview'), $this->payload)
        ->assertOk()->json('data.preview_token');
    $originalDescription = $this->target->description;
    $this->mock(ReservationReviewTaskSynchronizer::class)
        ->shouldReceive('reconcile')->once()->andThrow(new RuntimeException('Task reconciliation failed'));

    $this->withoutExceptionHandling();
    expect(fn () => $this->post(route('reservations.mergeReservations'), [
        ...$this->payload, 'description' => 'Changed instructions', 'preview_token' => $preview,
    ]))->toThrow(RuntimeException::class, 'Task reconciliation failed')
        ->and($this->target->fresh()->description)->toBe($originalDescription)
        ->and(DB::table('reservation_merge_redirects')->count())->toBe(0);
    $this->assertModelExists($this->source);
});

it('allows a unit resource administrator to merge managed bookings within their scope', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $otherTenant = Tenant::query()->whereKeyNot($tenant->id)->firstOrFail();
    $manager = makeTenantUserWithRole(ResponsibilitySeeder::RESERVATIONS, $tenant);
    $local = Resource::factory()->for($tenant)->create();
    $foreign = Resource::factory()->for($otherTenant)->create();

    Event::fake([ReservationResourceCreated::class]);
    $this->target->bookingItems()->create(['resource_id' => $local->id, 'state' => 'reserved']);
    $this->source->bookingItems()->create(['resource_id' => $local->id, 'state' => 'lent']);
    $otherSource = Reservation::factory()->create();
    $otherSource->bookingItems()->create(['resource_id' => $foreign->id, 'state' => 'reserved']);

    asUser($manager)->postJson(route('api.v1.admin.reservations.mergePreview'), [
        ...$this->payload, 'source_reservation_ids' => [$this->source->id, $otherSource->id],
    ])->assertForbidden();

    $token = $this->postJson(route('api.v1.admin.reservations.mergePreview'), $this->payload)
        ->assertOk()->json('data.preview_token');
    $this->post(route('reservations.mergeReservations'), [
        ...$this->payload, 'preview_token' => $token, 'description' => $this->target->description,
    ])->assertSessionHas('success');
    $this->assertModelMissing($this->source);
    $this->assertModelExists($otherSource);
});
