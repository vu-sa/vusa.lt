<?php

use App\Actions\Cadences\ResolveCadenceForInstitution;
use App\Models\Cadence;
use App\Models\Institution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

pest()->use(RefreshDatabase::class);

test('institution followers use one direct source and containment is inclusive', function (): void {
    $shared = Cadence::factory()->forYear(2025)->create();
    $next = Cadence::factory()->forYear(2026)->create();
    $source = Institution::factory()->create();
    $follower = Institution::factory()->create(['cadence_institution_id' => $source->id]);
    $nextFollower = Institution::factory()->create(['cadence_institution_id' => $follower->id]);
    $source->cadenceStarts()->create(['cadence_id' => $shared->id, 'date' => '2025-05-18']);
    $on = fn (Institution $institution, string $day) => ResolveCadenceForInstitution::execute($institution->id, Carbon::parse($day));

    expect($on($follower, '2025-05-17'))->toBeNull()
        ->and($on($follower, '2025-05-18')?->id)->toBe($shared->id)
        ->and($on($follower, '2026-05-17 23:59:59')?->id)->toBe($shared->id)
        ->and($on($follower, '2026-05-18')?->id)->toBe($next->id)
        ->and($on($nextFollower, '2025-05-18'))->toBeNull()
        ->and($on($nextFollower, '2025-07-01')?->id)->toBe($shared->id)
        ->and($on($follower, '2027-05-18'))->toBeNull();
});

test('batch resolution gives each institution its own dates for the shared id', function (): void {
    $cadence = Cadence::factory()->forYear(2025)->create();
    [$source, $other] = Institution::factory()->count(2)->create();
    $source->cadenceStarts()->create(['cadence_id' => $cadence->id, 'date' => '2025-08-01']);

    $windows = ResolveCadenceForInstitution::forInstitutions(collect([$source->id, $other->id]), Carbon::parse('2025-11-01'));

    expect($windows[$source->id]?->id)->toBe($cadence->id)
        ->and($windows[$source->id]?->start_date->toDateString())->toBe('2025-08-01')
        ->and($windows[$other->id]?->start_date->toDateString())->toBe('2025-07-01');
});
