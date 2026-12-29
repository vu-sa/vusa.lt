<?php

use App\Actions\Duties\ResolveTermCadences;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('a long term lists every cadence it covered, a running one stops at today and a future one lists none', function (): void {
    $this->travelTo('2026-12-29');
    Cadence::query()->delete();
    foreach (range(2018, 2028) as $year) {
        Cadence::factory()->create(['start_date' => "{$year}-07-01", 'end_date' => ($year + 1).'-06-30']);
    }
    $duty = Duty::factory()->create();
    // Beginnings recorded only from 2023 used to hide every year before them.
    $duty->institution->cadenceStarts()->create([
        'cadence_id' => Cadence::query()->where('start_date', '2023-07-01')->value('id'), 'date' => '2023-06-01',
    ]);
    $term = fn (string $start, ?string $end): Dutiable => Dutiable::factory()->create([
        'duty_id' => $duty->id, 'dutiable_id' => User::factory()->create()->id, 'start_date' => $start, 'end_date' => $end,
    ]);
    $terms = collect(['long' => $term('2018-07-01', '2023-06-30'), 'running' => $term('2025-07-01', '2028-06-30'), 'future' => $term('2027-07-01', null)]);

    $history = ResolveTermCadences::execute(collect([$duty]), $terms->values());
    $labels = collect($history['cadences'])->pluck('label', 'id');
    $served = fn (string $key): ?array => isset($history['terms'][$terms[$key]->id])
        ? array_map(fn (array $row): string => substr($labels[$row['id']], 0, 4), $history['terms'][$terms[$key]->id])
        : null;

    expect($served('long'))->toBe(['2018', '2019', '2020', '2021', '2022'])
        ->and($served('running'))->toBe(['2025', '2026'])
        ->and($served('future'))->toBeNull();
});
