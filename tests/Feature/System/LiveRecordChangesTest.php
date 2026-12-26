<?php

use App\Events\RecordUpdated;
use App\Models\Calendar;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Contracts\Broadcasting\Broadcaster;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\CallQueuedClosure;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;

pest()->use(RefreshDatabase::class);

test('one refresh follows the last of multiple committed writes in a request', function (): void {
    $reservation = Reservation::factory()->create();
    Event::fake([RecordUpdated::class]);

    Route::post('/testing/live-record-writes', function () use ($reservation) {
        DB::transaction(fn () => $reservation->update(['name' => 'First write']));
        Event::assertNotDispatched(RecordUpdated::class);
        DB::transaction(fn () => $reservation->update(['name' => 'Last write']));

        return response()->noContent();
    });

    $this->post('/testing/live-record-writes')->assertNoContent();

    expect($reservation->fresh()->name)->toBe('Last write');
    Event::assertDispatchedOnce(RecordUpdated::class);
});

test('a sync job between writes preserves the request actor and socket until the final refresh', function (): void {
    $actor = User::factory()->create();
    $reservation = Reservation::factory()->create();
    Event::fake([RecordUpdated::class]);

    Route::post('/testing/live-record-sync-job', function () use ($reservation) {
        DB::transaction(fn () => $reservation->update(['name' => 'Before sync job']));
        Queue::connection('sync')->push(CallQueuedClosure::create(static fn () => null));
        Event::assertNotDispatched(RecordUpdated::class);
        DB::transaction(fn () => $reservation->update(['name' => 'After sync job']));

        return response()->noContent();
    });

    asUser($actor)->withHeader('X-Socket-ID', '123.456')
        ->post('/testing/live-record-sync-job')->assertNoContent();

    expect($reservation->fresh()->name)->toBe('After sync job');
    Event::assertDispatchedOnce(RecordUpdated::class);
    Event::assertDispatched(RecordUpdated::class, fn (RecordUpdated $event) => $event->broadcastOn()->name === "private-records.reservation.{$reservation->id}"
        && $event->broadcastWith()['actor']['id'] === $actor->id
        && $event->socket === '123.456');
});

test('linking and unlinking a calendar event refreshes the meeting', function (): void {
    $meeting = Meeting::factory()->create();
    $event = Calendar::factory()->create();
    Event::fake([RecordUpdated::class]);

    Route::post('/testing/live-record-calendar/{linked}', function (int $linked) use ($meeting, $event) {
        $event->forceFill(['meeting_id' => $linked === 1 ? $meeting->id : null])->save();

        return response()->noContent();
    });

    $this->post('/testing/live-record-calendar/1')->assertNoContent();
    $this->post('/testing/live-record-calendar/0')->assertNoContent();

    Event::assertDispatchedTimes(RecordUpdated::class, 2);
});

test('the update says when the record itself was deleted', function (): void {
    $kept = Reservation::factory()->create();
    $deleted = Reservation::factory()->create();
    Event::fake([RecordUpdated::class]);

    Route::post('/testing/live-record-delete', function () use ($kept, $deleted) {
        $kept->update(['name' => 'Kept']);
        $deleted->delete();

        return response()->noContent();
    });

    $this->post('/testing/live-record-delete')->assertNoContent();

    foreach ([[$kept, false], [$deleted, true]] as [$reservation, $isDeleted]) {
        Event::assertDispatched(RecordUpdated::class, fn (RecordUpdated $event) => $event->broadcastOn()->name === "private-records.reservation.{$reservation->id}"
            && $event->broadcastWith()['deleted'] === $isDeleted);
    }
});

test('a rolled-back write and an unchanged save send no refresh', function (): void {
    $reservation = Reservation::factory()->create(['name' => 'Original']);
    Event::fake([RecordUpdated::class]);

    Route::post('/testing/live-record-rollback', function () use ($reservation) {
        DB::beginTransaction();
        $reservation->update(['name' => 'Rolled back']);
        DB::rollBack();
        $reservation->refresh()->save();

        return response()->noContent();
    });

    $this->post('/testing/live-record-rollback')->assertNoContent();

    expect($reservation->fresh()->name)->toBe('Original');
    Event::assertNotDispatched(RecordUpdated::class);
});

test('detaching a participant refreshes the reservation and detaching them again sends nothing', function (): void {
    $participant = User::factory()->create();
    $reservation = Reservation::factory()->hasAttached($participant)->create();
    Event::fake([RecordUpdated::class]);

    Route::delete('/testing/live-record-participant', function () use ($participant, $reservation) {
        $participant->reservations()->detach($reservation);

        return response()->noContent();
    });

    $this->delete('/testing/live-record-participant')->assertNoContent();
    $this->delete('/testing/live-record-participant')->assertNoContent();

    expect($reservation->users()->exists())->toBeFalse();
    Event::assertDispatchedOnce(RecordUpdated::class);
});

test('institution links refresh the meeting when attached and detached', function (): void {
    $meeting = Meeting::factory()->create();
    $institution = Institution::factory()->create();
    Event::fake([RecordUpdated::class]);

    Route::post('/testing/live-record-institution', function () use ($meeting, $institution) {
        $institution->meetings()->attach($meeting);

        return response()->noContent();
    });
    Route::delete('/testing/live-record-institution', function () use ($meeting, $institution) {
        $meeting->institutions()->detach($institution);

        return response()->noContent();
    });

    $this->post('/testing/live-record-institution')->assertNoContent();
    $this->delete('/testing/live-record-institution')->assertNoContent();

    expect($meeting->institutions()->exists())->toBeFalse();
    Event::assertDispatchedTimes(RecordUpdated::class, 2);
});

test('worker attempts publish committed changes anonymously and clear their state', function (): void {
    $reservation = Reservation::factory()->create();
    Event::fake([RecordUpdated::class]);
    $job = Mockery::mock(Job::class);
    $job->allows('payload')->andReturn([]);

    event(new JobProcessing('database', $job));
    DB::transaction(fn () => $reservation->update(['name' => 'Job write']));
    Event::assertNotDispatched(RecordUpdated::class);
    event(new JobAttempted('database', $job));

    event(new JobProcessing('database', $job));
    event(new JobAttempted('database', $job));
    $reservation->update(['name' => 'Command write']);

    Event::assertDispatchedOnce(RecordUpdated::class);
    Event::assertDispatched(RecordUpdated::class, fn (RecordUpdated $event) => $event->broadcastWith()['actor'] === null);
});

test('a failing broadcaster is reported without failing the write request', function (): void {
    $reservation = Reservation::factory()->create();
    Exceptions::fake();
    $failure = new RuntimeException('Reverb unavailable');
    $broadcaster = Mockery::mock(Broadcaster::class);
    $broadcaster->shouldReceive('broadcast')->once()->andThrow($failure);
    Broadcast::extend('failing-reverb', fn () => $broadcaster);
    config([
        'broadcasting.default' => 'failing-reverb',
        'broadcasting.connections.failing-reverb' => ['driver' => 'failing-reverb'],
    ]);

    Route::post('/testing/live-record-reverb', function () use ($reservation) {
        $reservation->update(['name' => 'Saved while Reverb was down']);

        return response()->noContent();
    });

    $this->post('/testing/live-record-reverb')->assertNoContent();

    expect($reservation->fresh()->name)->toBe('Saved while Reverb was down');
    Exceptions::assertReported(fn (RuntimeException $exception) => $exception === $failure);
});
