<?php

use App\Models\Cadence;
use App\Support\Dutiables\ServedCadences;

beforeEach(function (): void {
    $this->cadences = collect([2024, 2025, 2026, 2027])->map(fn (int $year) => new Cadence([
        'id' => 'c-'.$year, 'start_date' => "$year-01-01", 'end_date' => "$year-12-31",
    ]));
});

test('excludes a short spill-over and retains the greatest overlap for a short term', function (): void {
    expect(ServedCadences::forTerm($this->cadences, '2024-12-01', '2025-12-01', '2026-02-01')->pluck('id')->all())
        ->toBe(['c-2025'])
        ->and(ServedCadences::forTerm($this->cadences, '2024-12-29', '2025-01-09', '2026-02-01')->pluck('id')->all())
        ->toBe(['c-2025'])
        ->and(ServedCadences::forTerm($this->cadences, '2020-01-01', '2020-03-01', '2026-02-01')->all())
        ->toBe([]);
});

test('counts 45 inclusive days and includes all three qualifying cadences', function (): void {
    expect(ServedCadences::forTerm($this->cadences, '2024-11-17', '2026-02-14', '2026-08-01')->pluck('id')->all())
        ->toBe(['c-2024', 'c-2025', 'c-2026']);
});

test('counts an open term up to today and always includes the current cadence', function (): void {
    expect(ServedCadences::forTerm($this->cadences, '2024-01-01', null, '2026-01-03')->pluck('id')->all())
        ->toBe(['c-2024', 'c-2025', 'c-2026']);
});

test('orders a predecessor cadence and counts two duties in the same cadence once', function (): void {
    $predecessor = new Cadence(['id' => 'previous', 'start_date' => '2023-01-01', 'end_date' => '2023-12-31']);
    $prior = ServedCadences::forTerm(collect([$predecessor]), '2023-01-01', '2023-12-31', '2026-09-01');
    $firstDuty = ServedCadences::forTerm($this->cadences, '2024-01-01', '2025-12-31', '2026-09-01');
    $secondDuty = ServedCadences::forTerm($this->cadences, '2025-04-01', '2026-08-01', '2026-09-01');

    expect(ServedCadences::ordinals($secondDuty->concat($firstDuty)->concat($prior)))
        ->toBe(['previous' => 1, 'c-2024' => 2, 'c-2025' => 3, 'c-2026' => 4]);
});
