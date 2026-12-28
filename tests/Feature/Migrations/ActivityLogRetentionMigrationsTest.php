<?php

use App\Enums\MeetingType;
use App\Models\Activity;
use App\Models\LearningProgress;
use App\Models\LearningStep;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

test('credentials are removed from old entries and nothing else changes', function (): void {
    $user = User::factory()->create();
    $insert = fn (string $type, array $changes): int => DB::table('activity_log')->insertGetId([
        'description' => 'updated', 'event' => 'updated', 'subject_type' => $type, 'subject_id' => $user->id,
        'attribute_changes' => json_encode($changes), 'created_at' => '2026-04-01 10:00:00', 'updated_at' => '2026-04-01 10:00:00',
    ]);
    $leaking = $insert($user->getMorphClass(), [
        'attributes' => ['name' => 'Nauja', 'password' => 'hash-b', 'remember_token' => 'x'],
        'old' => ['name' => 'Sena', 'password' => 'hash-a', 'microsoft_token' => 'y'],
    ]);
    $clean = $insert($user->getMorphClass(), ['attributes' => ['name' => 'Kita'], 'old' => ['name' => 'Sena']]);
    $unrelated = $insert('form', ['attributes' => ['password' => 'field name']]);
    $untouched = DB::table('activity_log')->whereIn('id', [$clean, $unrelated])->orderBy('id')->get()->toArray();
    $migration = require database_path('migrations/2026_12_28_110000_remove_credentials_from_activity_log.php');

    $migration->up();
    $migration->up();

    $entry = DB::table('activity_log')->find($leaking);
    expect(json_decode($entry->attribute_changes, true))->toBe(['attributes' => ['name' => 'Nauja'], 'old' => ['name' => 'Sena']])
        ->and($entry->updated_at)->toBe('2026-04-01 10:00:00')
        ->and(DB::table('activity_log')->whereIn('id', [$clean, $unrelated])->orderBy('id')->get()->toArray())->toEqual($untouched);
});

test('a recorded meeting stays a finished step once its log entry is pruned', function (): void {
    $user = User::factory()->create();
    $step = LearningStep::query()->where('key', 'record_first_meeting')->first()
        ?? LearningStep::factory()->create(['key' => 'record_first_meeting', 'is_system' => true, 'is_active' => true]);
    $this->actingAs($user);
    $meeting = Meeting::create(['title' => 'Posėdis', 'start_time' => now(), 'type' => MeetingType::InPerson]);
    Activity::query()->where('subject_id', $meeting->id)->update(['created_at' => now()->subYears(3)]);
    $migration = require database_path('migrations/2026_12_28_110001_save_recorded_meeting_progress.php');

    $migration->up();
    $migration->up();

    expect(LearningProgress::query()->where('user_id', $user->id)->where('progressable_id', $step->id)->count())->toBe(1);
});
