<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

test('moving assignments to the pivot and back preserves their programmes and timestamps', function (): void {
    $original = DB::getDefaultConnection();
    $connection = 'dutiable_migration';
    config(["database.connections.$connection" => [
        'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true,
    ]]);
    DB::setDefaultConnection($connection);
    Schema::clearResolvedInstance('db.schema');

    try {
        Schema::create('study_programs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->softDeletes();
        });
        Schema::create('dutiables', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('study_program_id')->nullable()->constrained();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
        [$live, $trashed, $first, $second, $unassigned] = array_map(fn (): string => (string) Str::ulid(), range(1, 5));
        $timestamp = '2024-01-02 03:04:05';
        DB::table('study_programs')->insert([
            ['id' => $live, 'deleted_at' => null],
            ['id' => $trashed, 'deleted_at' => $timestamp],
        ]);
        DB::table('dutiables')->insert([
            ['id' => $first, 'study_program_id' => $live, 'updated_at' => $timestamp],
            ['id' => $second, 'study_program_id' => $trashed, 'updated_at' => $timestamp],
            ['id' => $unassigned, 'study_program_id' => null, 'updated_at' => $timestamp],
        ]);

        $migration = require database_path('migrations/2026_12_22_000500_add_programmes_and_levels_to_dutiables.php');
        $migration->up();

        expect(DB::table('dutiable_study_program')->where('position', 0)->pluck('study_program_id', 'dutiable_id')->all())
            ->toMatchArray([$first => $live, $second => $trashed])
            ->toHaveCount(2)
            ->and(DB::table('dutiables')->distinct()->pluck('updated_at')->all())->toBe([$timestamp]);

        DB::table('dutiable_study_program')->where('dutiable_id', $first)->update(['position' => 2]);
        DB::table('dutiable_study_program')->insert(['dutiable_id' => $first, 'study_program_id' => $trashed, 'position' => 1]);
        $migration->down();

        expect(DB::table('dutiables')->pluck('study_program_id', 'id')->all())
            ->toMatchArray([$first => $trashed, $second => $trashed, $unassigned => null])
            ->and(DB::table('dutiables')->distinct()->pluck('updated_at')->all())->toBe([$timestamp]);
    } finally {
        DB::setDefaultConnection($original);
        DB::purge($connection);
        Schema::clearResolvedInstance('db.schema');
    }
});
