<?php

use App\Models\Cadence;
use App\Models\Meeting;
use App\Services\Meetings\GanttTimelineBounds;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Cadence::query()->delete();
    Meeting::withTrashed()->forceDelete();
    GanttTimelineBounds::forget();
});

it('falls back to a one-year window around today when no cadences or meetings exist', function (): void {
    $this->travelTo('2026-11-29 12:00:00');

    expect(GanttTimelineBounds::resolve())->toBe([
        'min' => '2025-11-01',
        'max' => '2027-11-30',
    ]);
});

it('spans the earliest and latest cadence or meeting with two-month padding while keeping a one-year future floor', function (): void {
    $this->travelTo('2026-11-29 12:00:00');

    Cadence::factory()->create([
        'start_date' => '2023-07-01',
        'end_date' => '2024-06-30',
    ]);
    Meeting::factory()->create([
        'start_time' => '2022-03-15 10:00:00',
    ]);

    expect(GanttTimelineBounds::resolve())->toBe([
        'min' => '2022-01-01',
        'max' => '2027-11-30',
    ]);
});

it('extends the right bound past the one-year floor when a cadence or meeting reaches further ahead', function (): void {
    $this->travelTo('2026-11-29 12:00:00');

    Cadence::factory()->create([
        'start_date' => '2027-07-01',
        'end_date' => '2028-06-30',
    ]);

    expect(GanttTimelineBounds::resolve())->toBe([
        'min' => '2025-11-01',
        'max' => '2028-08-31',
    ]);
});

it('caches database extremes across calls and still advances the today window across midnight', function (): void {
    $this->travelTo('2026-11-30 23:00:00');
    Cadence::factory()->create([
        'start_date' => '2024-07-01',
        'end_date' => '2025-06-30',
    ]);

    expect(GanttTimelineBounds::resolve())->toBe([
        'min' => '2024-05-01',
        'max' => '2027-11-30',
    ])
        ->and(Cache::has(GanttTimelineBounds::CACHE_KEY))->toBeTrue();

    $queries = 0;
    DB::listen(function () use (&$queries): void {
        $queries++;
    });

    $this->travelTo('2026-12-01 01:00:00');

    expect(GanttTimelineBounds::resolve())->toBe([
        'min' => '2024-05-01',
        'max' => '2027-12-31',
    ])
        ->and($queries)->toBe(0);
});

it('invalidates the cache when meetings are created, rescheduled, soft-deleted, or restored', function (): void {
    $this->travelTo('2026-11-29 12:00:00');
    expect(GanttTimelineBounds::resolve()['min'])->toBe('2025-11-01');

    $meeting = Meeting::factory()->create(['start_time' => '2021-05-10 10:00:00']);
    expect(GanttTimelineBounds::resolve()['min'])->toBe('2021-03-01');

    $meeting->update(['start_time' => '2020-04-10 10:00:00']);
    expect(GanttTimelineBounds::resolve()['min'])->toBe('2020-02-01');

    $meeting->delete();
    expect(GanttTimelineBounds::resolve()['min'])->toBe('2025-11-01');

    $meeting->restore();
    expect(GanttTimelineBounds::resolve()['min'])->toBe('2020-02-01');
});

it('invalidates the cache when cadences are created, resized, or deleted', function (): void {
    $this->travelTo('2026-11-29 12:00:00');
    expect(GanttTimelineBounds::resolve())->toBe([
        'min' => '2025-11-01',
        'max' => '2027-11-30',
    ]);

    $cadence = Cadence::factory()->create([
        'start_date' => '2022-07-01',
        'end_date' => '2028-06-30',
    ]);
    expect(GanttTimelineBounds::resolve())->toBe([
        'min' => '2022-05-01',
        'max' => '2028-08-31',
    ]);

    $cadence->update(['start_date' => '2021-07-01']);
    expect(GanttTimelineBounds::resolve()['min'])->toBe('2021-05-01');

    $cadence->delete();
    expect(GanttTimelineBounds::resolve())->toBe([
        'min' => '2025-11-01',
        'max' => '2027-11-30',
    ]);
});
