<?php

use App\Models\Institution;
use App\Models\Task;
use App\Tasks\Enums\ActionType;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('renames only open periodicity tasks', function (): void {
    $institution = Institution::factory()->create(['name' => ['lt' => 'MIF taryba', 'en' => 'MIF council']]);
    $task = fn (ActionType $type, array $state = []): Task => Task::factory()->withActionType($type)
        ->create(['name' => 'Pranešti apie MIF taryba veiklą', 'taskable_id' => $institution->id, 'updated_at' => '2026-10-01 10:00:00', ...$state]);
    $open = $task(ActionType::PeriodicityGap);
    $completed = $task(ActionType::PeriodicityGap, ['completed_at' => now()]);
    $manual = $task(ActionType::Manual);

    (require database_path('migrations/2026_12_30_000000_rename_open_periodicity_tasks.php'))->up();

    expect($open->refresh()->name)->toBe('Ar vyko posėdis? MIF taryba')
        ->and($open->updated_at->toDateTimeString())->toBe('2026-10-01 10:00:00')
        ->and($completed->refresh()->name)->toBe('Pranešti apie MIF taryba veiklą')
        ->and($manual->refresh()->name)->toBe('Pranešti apie MIF taryba veiklą');
});
