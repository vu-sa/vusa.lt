<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use App\Support\MorphMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\NullEngine;

pest()->use(RefreshDatabase::class);

test('refreshes current holders and duties only for term changes effective in the three Vilnius days', function (): void {
    $this->travelTo(Carbon::parse('2026-06-10 00:15:00', 'Europe/Vilnius'));
    $institution = Institution::factory()->for(Tenant::query()->firstOrFail())->create();
    $terms = collect([
        'starts today' => ['2026-06-10', null],
        'starts on first day' => ['2026-06-08', null],
        'ends effective today' => ['2026-01-01', '2026-06-09'],
        'ends effective first day' => ['2026-01-01', '2026-06-07'],
        'starts before window' => ['2026-06-07', null],
        'starts tomorrow' => ['2026-06-11', null],
        'ends before window' => ['2026-01-01', '2026-06-06'],
        'last day today' => ['2026-01-01', '2026-06-10'],
        'trashed' => ['2026-06-10', null],
        'other morph' => ['2026-06-10', null],
    ])->map(function (array $dates, string $case) use ($institution): Dutiable {
        $duty = Duty::factory()->for($institution)->create();
        $user = User::factory()->create();
        $term = Dutiable::factory()->forDuty($duty)->forUser($user)->create([
            'start_date' => $dates[0],
            'end_date' => $dates[1],
            'dutiable_type' => $case === 'other morph' ? MorphMap::alias(Institution::class) : $user->getMorphClass(),
        ]);

        if ($case === 'trashed') {
            $user->delete();
            $duty->delete();
        }

        return $term;
    });

    $engine = new class extends NullEngine
    {
        /** @var array<class-string, array<string, array<string, mixed>>> */
        public array $indexed = [];

        public function update($models): void
        {
            foreach ($models as $model) {
                $this->indexed[$model::class][$model->getKey()] = $model->toSearchableArray();
            }
        }
    };
    $manager = app(EngineManager::class);
    $manager->extend('typesense', fn () => $engine);
    $manager->forgetEngines();

    $this->artisan('search:refresh-duty-terms')
        ->expectsOutput('Re-indexed 4 user(s) and 4 duty record(s).')
        ->assertSuccessful();

    expect(array_keys($engine->indexed[User::class]))->toEqualCanonicalizing($terms->take(4)->pluck('dutiable_id')->all())
        ->and(array_keys($engine->indexed[Duty::class]))->toEqualCanonicalizing($terms->take(4)->pluck('duty_id')->all());

    foreach ($terms->take(4) as $term) {
        $current = $term->end_date === null;
        $user = $engine->indexed[User::class][$term->dutiable_id];
        $duty = $engine->indexed[Duty::class][$term->duty_id];

        expect($user['current_duty_ids'])->toBe($current ? [$term->duty_id] : [])
            ->and($user['previous_duty_ids'])->toBe($current ? [] : [$term->duty_id])
            ->and($duty['current_user_ids'])->toBe($current ? [$term->dutiable_id] : [])
            ->and($duty['previous_user_ids'])->toBe($current ? [] : [$term->dutiable_id]);
    }
});
