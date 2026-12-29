<?php

use App\Actions\Cadences\ResolveCadenceForDuty;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Support\Dutiables\ServedCadences;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

pest()->use(RefreshDatabase::class);

describe('cadence resolution', function (): void {
    it('uses the duty source before the institution source and never writes a resolved copy', function (): void {
        [$institution, $conference, $other] = Institution::factory()->count(3)->create();
        $institution->update(['cadence_institution_id' => $conference->id]);
        $duty = Duty::factory()->for($institution)->create();
        $shared = Cadence::factory()->forYear(2025)->create();
        $conference->cadenceStarts()->create(['cadence_id' => $shared->id, 'date' => '2025-05-18']);
        $other->cadenceStarts()->create(['cadence_id' => $shared->id, 'date' => '2025-06-02']);

        $resolved = ResolveCadenceForDuty::execute($duty, Carbon::parse('2025-09-01'));
        expect($resolved?->id)->toBe($shared->id)
            ->and($resolved?->start_date->toDateString())->toBe('2025-05-18')
            ->and($resolved?->label)->toBe('2025–2026');
        expect(fn () => $resolved->saveQuietly())->toThrow(LogicException::class, 'read-only');
        expect($shared->fresh()->start_date->toDateString())->toBe('2025-07-01');

        $duty->cadence_institution_id = $other->id;
        expect(ResolveCadenceForDuty::applicableFor($duty)->sole()->start_date->toDateString())->toBe('2025-06-02');
    });

    it('keeps early years and projects a leap-day start without overflow', function (): void {
        $institution = Institution::factory()->create();
        $duty = Duty::factory()->for($institution)->create();
        $shared = collect(range(2018, 2025))->mapWithKeys(fn (int $year): array => [$year => Cadence::factory()->forYear($year)->create()]);
        $institution->cadenceStarts()->create(['cadence_id' => $shared[2024]->id, 'date' => '2024-02-29']);

        $windows = ResolveCadenceForDuty::applicableFor($duty)->keyBy('id');
        expect($windows[$shared[2018]->id]->start_date->toDateString())->toBe('2018-07-01')
            ->and($windows[$shared[2023]->id]->end_date->toDateString())->toBe('2024-02-28')
            ->and($windows[$shared[2024]->id]->end_date->toDateString())->toBe('2025-02-27')
            ->and($windows[$shared[2025]->id]->start_date->toDateString())->toBe('2025-02-28')
            ->and($windows[$shared[2025]->id]->projected)->toBeTrue();
        expect(ServedCadences::forTerm($windows, '2018-07-01', '2023-12-31', '2026-01-01')->pluck('id')->all())
            ->toBe($shared->only(range(2018, 2023))->pluck('id')->all());
    });

    it('repeats the last beginning over a skipped year and leaves gaps between shared cadences alone', function (): void {
        $institution = Institution::factory()->create();
        $duty = Duty::factory()->for($institution)->create();
        $shared = collect([2020, 2022, 2023, 2024, 2025])->mapWithKeys(fn (int $year): array => [$year => Cadence::factory()->forYear($year)->create()]);
        $institution->cadenceStarts()->create(['cadence_id' => $shared[2023]->id, 'date' => '2023-05-15']);
        $institution->cadenceStarts()->create(['cadence_id' => $shared[2025]->id, 'date' => '2025-04-20']);

        $windows = ResolveCadenceForDuty::applicableFor($duty)->keyBy('id');
        expect($windows[$shared[2020]->id]->end_date->toDateString())->toBe('2021-06-30')
            ->and($windows[$shared[2022]->id]->end_date->toDateString())->toBe('2023-05-14')
            ->and($windows[$shared[2024]->id]->start_date->toDateString())->toBe('2024-05-15')
            ->and($windows[$shared[2024]->id]->projected)->toBeTrue()
            ->and($windows[$shared[2024]->id]->end_date->toDateString())->toBe('2025-04-19');
    });

    it('falls back to the global ladder when the institution has no cadences', function (): void {
        $duty = Duty::factory()->for(Institution::factory())->create();
        $global = Cadence::factory()->forYear(2025)->create();

        $resolved = ResolveCadenceForDuty::execute($duty, Carbon::parse('2025-09-01'));

        expect($resolved?->id)->toBe($global->id);
    });

    it('returns null when no cadence exists at all', function (): void {
        $duty = Duty::factory()->for(Institution::factory())->create();

        expect(ResolveCadenceForDuty::execute($duty))->toBeNull();
    });

    it('picks the term containing the reference date', function (): void {
        $duty = Duty::factory()->for(Institution::factory())->create();
        Cadence::factory()->forYear(2024)->create();
        $current = Cadence::factory()->forYear(2025)->create();
        Cadence::factory()->forYear(2026)->create();

        $resolved = ResolveCadenceForDuty::execute($duty, Carbon::parse('2026-01-15'));

        expect($resolved?->id)->toBe($current->id);
    });

    it('picks the newer duty cadence on the shared day', function (): void {
        $this->travelTo('2026-07-01 14:00:00');
        $duty = Duty::factory()->create();
        $new = Cadence::factory()->forYear(2026)->create();
        $old = Cadence::factory()->forYear(2025)->create(['end_date' => '2026-07-01']);

        expect(ResolveCadenceForDuty::execute($duty)?->id)->toBe($new->id)
            ->and(ResolveCadenceForDuty::execute($duty, today()->subDay())?->id)->toBe($old->id);
    });

    it('falls forward to the next upcoming term when the date precedes every cadence', function (): void {
        $duty = Duty::factory()->for(Institution::factory())->create();
        $first = Cadence::factory()->forYear(2025)->create();
        Cadence::factory()->forYear(2026)->create();

        $resolved = ResolveCadenceForDuty::execute($duty, Carbon::parse('2020-01-01'));

        expect($resolved?->id)->toBe($first->id);
    });

    it('falls back to the latest past term when the date follows every cadence', function (): void {
        $duty = Duty::factory()->for(Institution::factory())->create();
        Cadence::factory()->forYear(2024)->create();
        $latest = Cadence::factory()->forYear(2025)->create();

        $resolved = ResolveCadenceForDuty::execute($duty, Carbon::parse('2099-01-01'));

        expect($resolved?->id)->toBe($latest->id);
    });

    it('resolves duties across institutions in a fixed batch of three queries', function (): void {
        $duties = Institution::factory()->count(3)->create()
            ->map(fn (Institution $institution): Duty => Duty::factory()->for($institution)->create());
        Cadence::factory()->forYear(2025)->create();

        DB::enableQueryLog();
        try {
            foreach ([$duties->take(1), $duties] as $batch) {
                DB::flushQueryLog();
                $resolved = ResolveCadenceForDuty::forDuties($batch, Carbon::parse('2025-09-01'));

                expect($resolved)->toHaveCount($batch->count())
                    ->and(DB::getQueryLog())->toHaveCount(3);
            }
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    });
});

describe('dutiable scopes', function (): void {
    it('counts a row ending today as current but a future start as not yet active', function (): void {
        $duty = Duty::factory()->for(Institution::factory())->create();
        $user = User::factory()->create();

        $endingToday = Dutiable::factory()->create([
            'duty_id' => $duty->id,
            'dutiable_id' => $user->id,
            'start_date' => now()->subYear()->toDateString(),
            'end_date' => now()->toDateString(),
        ]);

        $startsTomorrow = Dutiable::factory()->create([
            'duty_id' => $duty->id,
            'dutiable_id' => User::factory()->create()->id,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => null,
        ]);

        $current = Dutiable::query()->notEnded()->pluck('id');
        $activeToday = Dutiable::query()->activeOn()->pluck('id');

        // current() is seat-allocation semantics: a future start already holds the seat.
        expect($current)->toContain($endingToday->id)->toContain($startsTomorrow->id);

        // activeOn() is point-in-time: the future start is not in force yet.
        expect($activeToday)->toContain($endingToday->id)->not->toContain($startsTomorrow->id);
    });
});
