<?php

use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Task;
use App\Models\Tenant;
use App\Tasks\Enums\ActionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

pest()->use(RefreshDatabase::class);

test('restores times for open reservation deadlines and preserves task history', function (): void {
    $this->travelTo('2026-12-27 08:00:00');
    $migration = require database_path('migrations/2026_12_27_220001_preserve_task_deadline_times.php');
    $migration->down();

    $reservation = Reservation::factory()->create();
    $emptyReservation = Reservation::factory()->create();
    $resource = Resource::factory()->for(Tenant::query()->first())->create();
    foreach ([
        ['reserved', '2026-12-27 11:00:00', '2026-12-28 19:00:00'],
        ['lent', '2026-12-27 14:15:00', '2026-12-28 16:00:00'],
        ['returned', '2026-12-27 12:00:00', '2026-12-28 17:45:00'],
        ['created', '2026-12-27 18:00:00', '2026-12-28 20:00:00'],
    ] as [$state, $startTime, $endTime]) {
        DB::table('reservation_resource')->insert([
            'reservation_id' => $reservation->id,
            'resource_id' => $resource->id,
            'state' => $state,
            'start_time' => $startTime,
            'end_time' => $endTime,
        ]);
    }

    $oldTimestamp = '2026-12-26 10:00:00';
    $tasks = Task::factory()->forReservation($reservation)->state([
        'due_date' => '2026-12-27',
        'created_at' => $oldTimestamp,
        'updated_at' => $oldTimestamp,
    ]);
    $pickup = $tasks->withActionType(ActionType::Pickup)->create();
    $return = $tasks->withActionType(ActionType::Return)->create([
        'due_date' => '2026-12-28',
    ]);
    $completed = $tasks->withActionType(ActionType::Pickup)->completed()->create();
    $approval = $tasks->withActionType(ActionType::Approval)->create();
    $unmatched = $tasks->forReservation($emptyReservation)->withActionType(ActionType::Return)->create();
    $otherSubject = $tasks->withActionType(ActionType::Pickup)->create(['taskable_type' => 'meeting']);

    $migration->up();

    expect(Schema::getColumnType('tasks', 'due_date'))->toBe('datetime');
    $this->assertDatabaseHas('tasks', [
        'id' => $pickup->id, 'due_date' => '2026-12-27 14:15:00', 'created_at' => $oldTimestamp, 'updated_at' => $oldTimestamp,
    ]);
    $this->assertDatabaseHas('tasks', [
        'id' => $return->id, 'due_date' => '2026-12-28 17:45:00', 'created_at' => $oldTimestamp, 'updated_at' => $oldTimestamp,
    ]);
    foreach ([$completed, $approval, $unmatched, $otherSubject] as $untouched) {
        expect($untouched->fresh()->due_date->toDateTimeString())->toBe('2026-12-27 00:00:00');
    }
});
