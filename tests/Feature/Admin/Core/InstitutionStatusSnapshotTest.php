<?php

use App\Enums\InstitutionActivityStatus;
use App\Models\Institution;
use App\Models\InstitutionCheckIn;
use App\Models\InstitutionStatusSnapshot;
use App\Models\Meeting;
use App\Models\Tenant;
use App\Services\InstitutionStatusSnapshotService;
use App\Services\RepStatisticsCache;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo('2026-10-20 10:00:00');

    $this->tenant = Tenant::factory()->create(['type' => 'padalinys']);
    $this->institution = Institution::factory()->for($this->tenant)->create(['meeting_periodicity_days' => 10]);
});

function snapshotFor(Tenant $tenant, string $day): InstitutionStatusSnapshot
{
    return InstitutionStatusSnapshot::query()->where('tenant_id', $tenant->id)->whereDate('taken_on', $day)->firstOrFail();
}

function capturedStatusRows(): array
{
    return InstitutionStatusSnapshot::query()->orderBy('taken_on')->orderBy('tenant_id')->get()
        ->map(fn ($row) => $row->attributesToArray())
        ->map(fn ($row) => array_diff_key($row, ['id' => true]))->all();
}

test('a late-registered meeting is activity on the day it was entered, not a rewrite of the past', function (): void {
    // Held on 12 Oct, entered on 15 Oct: until the 15th the body looked like it had no activity.
    $meeting = Meeting::factory()->create(['start_time' => '2026-10-12 12:00:00', 'created_at' => '2026-10-15 09:00:00']);
    $meeting->institutions()->attach($this->institution->id);

    app(InstitutionStatusSnapshotService::class)->capture(now()->subDays(12), now()->subDay(), reconstructed: true);

    $beforeEntry = snapshotFor($this->tenant, '2026-10-14');
    expect($beforeEntry->no_activity)->toBe(1)
        ->and($beforeEntry->current)->toBe(0)
        ->and($beforeEntry->is_reconstructed)->toBeTrue();

    $entryDay = snapshotFor($this->tenant, '2026-10-15');
    expect($entryDay->meetings_registered)->toBe(1)
        ->and($entryDay->left_attention)->toBe(1)
        ->and($entryDay->entered_attention)->toBe(0)
        ->and(snapshotFor($this->tenant, '2026-10-12')->meetings_held)->toBe(0)
        ->and(snapshotFor($this->tenant, '2026-10-15')->meetings_held)->toBe(0);
});

test('check-ins registered and meetings held are counted on their own day', function (): void {
    $meeting = Meeting::factory()->create(['start_time' => '2026-10-10 12:00:00', 'created_at' => '2026-10-09 09:00:00']);
    $meeting->institutions()->attach($this->institution->id);
    InstitutionCheckIn::factory()->for($this->institution)->create([
        'start_date' => '2026-10-12',
        'end_date' => '2026-10-14',
        'created_at' => '2026-10-12 08:00:00',
    ]);

    app(InstitutionStatusSnapshotService::class)->capture(now()->subDays(12), now()->subDay(), reconstructed: false);

    expect(snapshotFor($this->tenant, '2026-10-10')->meetings_held)->toBe(1)
        ->and(snapshotFor($this->tenant, '2026-10-09')->meetings_registered)->toBe(1)
        ->and(snapshotFor($this->tenant, '2026-10-12')->check_ins_registered)->toBe(1);
});

test('capturing a range twice keeps one row per padalinys and day, and never stores today', function (): void {
    $service = app(InstitutionStatusSnapshotService::class);

    $service->capture(now()->subDays(3), now(), reconstructed: false);
    $service->capture(now()->subDays(3), now(), reconstructed: false);

    $rows = InstitutionStatusSnapshot::query()->where('tenant_id', $this->tenant->id)->get();

    expect($rows)->toHaveCount(3)
        ->and($rows->pluck('taken_on')->map->toDateString()->contains('2026-10-20'))->toBeFalse();
});

test('changes in attention are counted from the stored day before, not from a replay of it', function (): void {
    // Replayed, the institution has no activity on either day, so nothing would have changed.
    InstitutionStatusSnapshot::factory()->for($this->tenant)->create([
        'taken_on' => '2026-10-18',
        'institution_statuses' => [$this->institution->id => InstitutionActivityStatus::Healthy->value],
    ]);

    app(InstitutionStatusSnapshotService::class)->capture(now()->subDay(), now()->subDay(), reconstructed: false);

    $snapshot = snapshotFor($this->tenant, '2026-10-19');
    expect($snapshot->no_activity)->toBe(1)
        ->and($snapshot->entered_attention)->toBe(1)
        ->and($snapshot->left_attention)->toBe(0);
});

test('metrics:reps:snapshot closes yesterday, and --from rebuilds a range as reconstructed', function (): void {
    Artisan::call('metrics:reps:snapshot');

    expect(snapshotFor($this->tenant, '2026-10-19')->is_reconstructed)->toBeFalse();

    Artisan::call('metrics:reps:snapshot', ['--from' => '2026-10-15']);

    expect(InstitutionStatusSnapshot::query()->where('tenant_id', $this->tenant->id)->count())->toBe(180)
        ->and(snapshotFor($this->tenant, '2026-10-17')->is_reconstructed)->toBeTrue();
});

test('a run refreshes the cached history', function (): void {
    RepStatisticsCache::remember('snapshot-command', fn () => 'cached', history: true);

    $this->artisan('metrics:reps:snapshot', ['--from' => '2026-10-19'])->assertSuccessful();

    expect(RepStatisticsCache::remember('snapshot-command', fn () => 'refreshed', history: true))->toBe('refreshed');
});

test('a future start date is refused', function (): void {
    $this->artisan('metrics:reps:snapshot', ['--from' => '2026-10-21'])->assertFailed();
});

test('capture resumes after a failed progress callback without rewriting committed days', function (): void {
    $service = app(InstitutionStatusSnapshotService::class);
    $from = CarbonImmutable::parse('2026-10-16');
    $progress = 0;
    expect(fn () => $service->capture($from, now(), false, progress: function () use (&$progress): void {
        if (++$progress === 2) {
            throw new RuntimeException('Interrupted');
        }
    }))->toThrow(RuntimeException::class, 'Interrupted');
    $committed = capturedStatusRows();

    expect(collect($committed)->pluck('taken_on')->unique()->values()->all())->toBe(['2026-10-16', '2026-10-17']);
    $service->capture($from, now(), false);
    expect(array_slice(capturedStatusRows(), 0, count($committed)))->toBe($committed);
});

test('a failed bulk write rolls back only its day', function (): void {
    $writes = 0;
    $interrupt = true;
    DB::listen(function ($query) use (&$writes, &$interrupt): void {
        if ($interrupt && str_starts_with($query->sql, 'insert') && str_contains($query->sql, 'institution_status_snapshots') && ++$writes === 2) {
            throw new RuntimeException('Write interrupted');
        }
    });
    $service = app(InstitutionStatusSnapshotService::class);
    expect(fn () => $service->capture(now()->subDays(3), now(), false))->toThrow(RuntimeException::class, 'Write interrupted')
        ->and(InstitutionStatusSnapshot::query()->pluck('taken_on')->map->toDateString()->unique()->values()->all())->toBe(['2026-10-17']);

    $interrupt = false;
    $service->capture(now()->subDays(3), now(), false);
    expect(InstitutionStatusSnapshot::query()->distinct()->count('taken_on'))->toBe(3);
});

test('snapshot reads are constant and writes are batched by day', function (): void {
    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        if (str_contains($query->sql, 'institution_status_snapshots')) {
            $queries[] = $query->sql;
        }
    });

    app(InstitutionStatusSnapshotService::class)->capture(now()->subDays(3), now(), false);

    expect(collect($queries)->filter(fn ($sql) => str_starts_with($sql, 'select')))->toHaveCount(1)
        ->and(collect($queries)->filter(fn ($sql) => str_starts_with($sql, 'insert')))->toHaveCount(3);
});
