<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

pest()->use(RefreshDatabase::class);

test('archive backfill keeps legacy timestamps and ends leftover terms and derived seats', function (): void {
    $this->travelTo('2026-12-27 12:00:00');
    $migration = require database_path('migrations/2026_12_27_230000_archive_institutions_and_duties.php');
    $migration->down();

    $updatedAt = '2026-11-09 15:00:00';
    $loggedAt = '2026-11-01 14:30:00';
    $closed = (string) Str::ulid();
    $open = (string) Str::ulid();
    $upcoming = (string) Str::ulid();
    $upcomingDuty = (string) Str::ulid();
    $closedDuty = (string) Str::ulid();
    $inactiveDuty = (string) Str::ulid();
    $openDuty = (string) Str::ulid();

    DB::table('institutions')->insert([
        ['id' => $closed, 'alias' => 'legacy-closed', 'is_active' => 0, 'updated_at' => $updatedAt],
        ['id' => $upcoming, 'alias' => 'legacy-upcoming', 'is_active' => 0, 'updated_at' => $updatedAt],
        ['id' => $open, 'alias' => 'legacy-open', 'is_active' => 1, 'updated_at' => $updatedAt],
    ]);
    DB::table('duties')->insert([
        ['id' => $closedDuty, 'institution_id' => $closed, 'is_active' => 1, 'updated_at' => $updatedAt],
        ['id' => $upcomingDuty, 'institution_id' => $upcoming, 'is_active' => 1, 'updated_at' => $updatedAt],
        ['id' => $inactiveDuty, 'institution_id' => $open, 'is_active' => 0, 'updated_at' => $updatedAt],
        ['id' => $openDuty, 'institution_id' => $open, 'is_active' => 1, 'updated_at' => $updatedAt],
    ]);
    DB::table('activity_log')->insert([
        'description' => 'institution_deactivated', 'subject_type' => 'institution',
        'subject_id' => $closed, 'created_at' => $loggedAt,
    ]);

    $term = (string) Str::ulid();
    $seat = (string) Str::ulid();
    $future = (string) Str::ulid();
    $past = (string) Str::ulid();
    $unrelated = (string) Str::ulid();
    $user = (string) Str::ulid();
    $termAttributes = ['dutiable_type' => 'user', 'dutiable_id' => $user, 'start_date' => '2026-01-01', 'updated_at' => $updatedAt];
    DB::table('dutiables')->insert([
        [...$termAttributes, 'id' => $term, 'duty_id' => $closedDuty, 'via_dutiable_id' => null, 'end_date' => null],
        [...$termAttributes, 'id' => $seat, 'duty_id' => $openDuty, 'via_dutiable_id' => $term, 'end_date' => '2027-01-01'],
        [...$termAttributes, 'id' => $future, 'duty_id' => $upcomingDuty, 'via_dutiable_id' => null, 'start_date' => '2026-12-27', 'end_date' => null],
        [...$termAttributes, 'id' => $past, 'duty_id' => $closedDuty, 'via_dutiable_id' => null, 'end_date' => '2026-10-01'],
        [...$termAttributes, 'id' => $unrelated, 'duty_id' => $openDuty, 'via_dutiable_id' => null, 'end_date' => null],
    ]);

    $migration->up();

    $this->assertDatabaseHas('institutions', ['id' => $closed, 'archived_at' => $loggedAt, 'updated_at' => $updatedAt, 'is_public' => 1]);
    $this->assertDatabaseHas('institutions', ['id' => $open, 'archived_at' => null, 'updated_at' => $updatedAt, 'is_public' => 1]);
    $this->assertDatabaseHas('institutions', ['id' => $upcoming, 'archived_at' => null, 'updated_at' => $updatedAt, 'is_public' => 0]);
    $this->assertDatabaseHas('dutiables', ['id' => $future, 'end_date' => null, 'updated_at' => $updatedAt]);
    $this->assertDatabaseHas('duties', ['id' => $inactiveDuty, 'archived_at' => $updatedAt, 'updated_at' => $updatedAt]);
    $this->assertDatabaseHas('duties', ['id' => $closedDuty, 'archived_at' => null, 'updated_at' => $updatedAt]);
    foreach ([$term, $seat] as $id) {
        $this->assertDatabaseHas('dutiables', [
            'id' => $id, 'end_date' => '2026-12-26', 'ended_by_institution_deactivation' => 1, 'updated_at' => $updatedAt,
        ]);
    }
    $this->assertDatabaseHas('dutiables', ['id' => $past, 'end_date' => '2026-10-01', 'ended_by_institution_deactivation' => 0, 'updated_at' => $updatedAt]);
    $this->assertDatabaseHas('dutiables', ['id' => $unrelated, 'end_date' => null, 'updated_at' => $updatedAt]);
});
