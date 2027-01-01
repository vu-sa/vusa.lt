<?php

use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();

    $role = Role::firstOrCreate(['name' => ResponsibilitySeeder::UNIT_COMMUNICATION, 'guard_name' => 'web']);
    $role->givePermissionTo([
        'duties.read.padalinys',
        'duties.create.padalinys',
        'duties.update.padalinys',
        'users.read.padalinys',
    ]);

    $this->dutyManager = makeUser($this->tenant);
    $this->dutyManagerDuty = $this->dutyManager->duties()->first();
    $this->dutyManagerDuty->assignRole(ResponsibilitySeeder::UNIT_COMMUNICATION);

    $this->institution = $this->dutyManagerDuty->institution;
});

function timelineUrl(string $scope, string $scopeId, array $extra = []): string
{
    return route('api.v1.admin.dutiableTimeline.index', ['scope' => $scope, 'scope_id' => $scopeId, ...$extra]);
}

describe('unauthorized access', function (): void {
    test('a guest is rejected', function (): void {
        $this->getJson(timelineUrl('duty', $this->dutyManagerDuty->id))->assertUnauthorized();
    });

    test('an unknown scope value is rejected', function (): void {
        asUser($this->dutyManager)
            ->getJson(timelineUrl('everything', $this->dutyManagerDuty->id))
            ->assertStatus(422);
    });

    test('a scope id that resolves to nothing is a validation error, not a 403', function (): void {
        asUser($this->dutyManager)
            ->getJson(timelineUrl('duty', '01jnotarealdutyatall00000'))
            ->assertStatus(422);
    });
});

describe('authorized access', function (): void {
    test('a duty scope groups rows by their holder', function (): void {
        $holder = makeUser($this->tenant);

        Dutiable::factory()->create([
            'duty_id' => $this->dutyManagerDuty->id,
            'dutiable_id' => $holder->id,
            'start_date' => '2025-07-01',
            'end_date' => '2026-06-30',
        ]);

        $response = asUser($this->dutyManager)
            ->getJson(timelineUrl('duty', $this->dutyManagerDuty->id))
            ->assertOk();

        expect($response->json('success'))->toBeTrue()
            ->and($response->json('data.scope.type'))->toBe('duty')
            ->and(collect($response->json('data.groups'))->pluck('kind')->unique()->all())->toBe(['user']);

        $row = collect($response->json('data.rows'))->firstWhere('holder_id', $holder->id);
        expect($row['start_date'])->toBe('2025-07-01')
            ->and($row['end_date'])->toBe('2026-06-30')
            ->and($row['group_key'])->toBe('user:'.$holder->id);
    });

    test('a user scope groups rows by duty', function (): void {
        $response = asUser($this->dutyManager)
            ->getJson(timelineUrl('user', $this->dutyManager->id))
            ->assertOk();

        expect(collect($response->json('data.groups'))->pluck('kind')->unique()->all())->toBe(['duty']);
    });

    test('an institution scope spans every duty in the institution', function (): void {
        $other = Duty::factory()->create(['institution_id' => $this->institution->id]);
        Dutiable::factory()->create([
            'duty_id' => $other->id,
            'dutiable_id' => makeUser($this->tenant)->id,
            'start_date' => '2025-07-01',
        ]);

        $response = asUser($this->dutyManager)
            ->getJson(timelineUrl('institution', $this->institution->id))
            ->assertOk();

        expect(collect($response->json('data.rows'))->pluck('duty_id'))->toContain($other->id);
    });

    test('the institution bands and duty row windows can differ for the same cadence id', function (): void {
        $cadence = Cadence::factory()->forYear(2025)->create();
        $source = Institution::factory()->create();
        $source->cadenceStarts()->create(['cadence_id' => $cadence->id, 'date' => '2025-05-18']);
        $this->dutyManagerDuty->forceFill(['cadence_institution_id' => $source->id])->save();

        $response = asUser($this->dutyManager)->getJson(timelineUrl('institution', $this->institution->id))->assertOk();

        expect($response->json('data.cadences.0.id'))->toBe($cadence->id)
            ->and($response->json('data.cadences.0.start_date'))->toBe('2025-07-01')
            ->and($response->json("data.cadence_windows.{$this->dutyManagerDuty->id}.0"))
            ->toMatchArray(['id' => $cadence->id, 'start_date' => '2025-05-18', 'shifted' => true, 'threshold_days' => 90]);

        asUser($this->dutyManager)->getJson(timelineUrl('duty', $this->dutyManagerDuty->id))
            ->assertOk()->assertJsonPath('data.cadences.0.start_date', '2025-05-18');
    });

    test('include_ended=false drops rows that have already finished', function (): void {
        $ended = Dutiable::factory()->create([
            'duty_id' => $this->dutyManagerDuty->id,
            'dutiable_id' => makeUser($this->tenant)->id,
            'start_date' => '2020-07-01',
            'end_date' => '2021-06-30',
        ]);

        $withEnded = asUser($this->dutyManager)->getJson(timelineUrl('duty', $this->dutyManagerDuty->id))->assertOk();
        expect(collect($withEnded->json('data.rows'))->pluck('id'))->toContain($ended->id);

        $withoutEnded = asUser($this->dutyManager)
            ->getJson(timelineUrl('duty', $this->dutyManagerDuty->id, ['include_ended' => 'false']))
            ->assertOk();

        expect(collect($withoutEnded->json('data.rows'))->pluck('id'))->not->toContain($ended->id);
    });
});

describe('ex officio rows', function (): void {
    /**
     * Derived rows mirror their source and DutiableController strips date edits on them,
     * so the editor must never offer the gesture — `editable` has to be false regardless
     * of how much permission the actor holds.
     */
    test('a derived row is never editable and points at its source', function (): void {
        $holder = makeUser($this->tenant);

        $source = Dutiable::factory()->create([
            'duty_id' => $this->dutyManagerDuty->id,
            'dutiable_id' => $holder->id,
            'start_date' => '2025-07-01',
        ]);

        $targetDuty = Duty::factory()->create(['institution_id' => $this->institution->id]);

        $derived = Dutiable::factory()->create([
            'duty_id' => $targetDuty->id,
            'dutiable_id' => $holder->id,
            'via_dutiable_id' => $source->id,
            'start_date' => '2025-07-01',
        ]);

        $response = asUser($this->dutyManager)
            ->getJson(timelineUrl('institution', $this->institution->id))
            ->assertOk();

        $rows = collect($response->json('data.rows'))->keyBy('id');

        expect($rows[$derived->id]['is_derived'])->toBeTrue()
            ->and($rows[$derived->id]['editable'])->toBeFalse()
            ->and($rows[$derived->id]['source']['id'])->toBe($source->id);
    });

    test('a source row advertises the derived rows that follow it', function (): void {
        $holder = makeUser($this->tenant);

        $source = Dutiable::factory()->create([
            'duty_id' => $this->dutyManagerDuty->id,
            'dutiable_id' => $holder->id,
            'start_date' => '2025-07-01',
        ]);

        $targetDuty = Duty::factory()->create(['institution_id' => $this->institution->id]);
        $derived = Dutiable::factory()->create([
            'duty_id' => $targetDuty->id,
            'dutiable_id' => $holder->id,
            'via_dutiable_id' => $source->id,
            'start_date' => '2025-07-01',
        ]);

        $response = asUser($this->dutyManager)
            ->getJson(timelineUrl('institution', $this->institution->id))
            ->assertOk();

        $rows = collect($response->json('data.rows'))->keyBy('id');

        expect($rows[$source->id]['derived_ids'])->toContain($derived->id);
    });
});

describe('tenant isolation', function (): void {
    test('a duty in another tenant is not readable', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->first();
        $foreignDuty = Duty::factory()->create([
            'institution_id' => Institution::factory()->create(['tenant_id' => $otherTenant->id])->id,
        ]);

        asUser($this->dutyManager)
            ->getJson(timelineUrl('duty', $foreignDuty->id))
            ->assertForbidden();
    });

    test('rows the actor cannot manage come back visible but not editable', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->first();
        $foreignInstitution = Institution::factory()->create(['tenant_id' => $otherTenant->id]);
        $foreignDuty = Duty::factory()->create(['institution_id' => $foreignInstitution->id]);

        $assignment = Dutiable::factory()->create([
            'duty_id' => $foreignDuty->id,
            'dutiable_id' => User::factory()->create()->id,
            'start_date' => '2025-07-01',
        ]);

        $reader = makeUser($otherTenant);
        $reader->givePermissionTo('duties.read.padalinys');

        $rows = asUser($reader)
            ->getJson(timelineUrl('duty', $foreignDuty->id))
            ->assertOk()
            ->json('data.rows');

        expect($rows)->toHaveCount(1)
            ->and($rows[0]['id'])->toBe($assignment->id)
            ->and($rows[0]['editable'])->toBeFalse();
    });
});

describe('row ordering', function (): void {
    test('rows carry the term they sit in and sort newest term first', function (): void {
        $older = Cadence::factory()->create([
            'start_date' => '2023-07-01', 'end_date' => '2024-06-30',
        ]);
        $newer = Cadence::factory()->create([
            'start_date' => '2024-07-01', 'end_date' => '2025-06-30',
        ]);

        $old = Dutiable::factory()->create([
            'duty_id' => $this->dutyManagerDuty->id,
            'dutiable_id' => makeUser($this->tenant)->id,
            'start_date' => '2023-07-01',
            'end_date' => '2024-06-30',
        ]);
        $new = Dutiable::factory()->create([
            'duty_id' => $this->dutyManagerDuty->id,
            'dutiable_id' => makeUser($this->tenant)->id,
            'start_date' => '2024-07-01',
            'end_date' => '2025-06-30',
        ]);

        $rows = collect(
            asUser($this->dutyManager)
                ->getJson(timelineUrl('duty', $this->dutyManagerDuty->id))
                ->assertOk()
                ->json('data.rows')
        )->whereIn('id', [$old->id, $new->id])->values();

        expect($rows[0]['id'])->toBe($new->id)
            ->and($rows[0]['cadence_id'])->toBe($newer->id)
            ->and($rows[1]['id'])->toBe($old->id)
            ->and($rows[1]['cadence_id'])->toBe($older->id);
    });
});

/**
 * Terms are boundaries, not buckets: a seat is measured by the span it covers. Real
 * assignments start weeks either side of 1 July and are routinely renewed, so both halves
 * matter — where a row primarily sits, and everything it touches on the way.
 */
describe('cadence membership', function (): void {
    beforeEach(function (): void {
        $this->terms = collect([
            ['2023-07-01', '2024-06-30'],
            ['2024-07-01', '2025-06-30'],
            ['2025-07-01', '2026-06-30'],
        ])->mapWithKeys(fn (array $window, int $index) => [
            $index => Cadence::factory()->create([
                'start_date' => $window[0], 'end_date' => $window[1],
            ]),
        ]);
    });

    function timelineRow(string $startDate, ?string $endDate): array
    {
        $row = Dutiable::factory()->create([
            'duty_id' => test()->dutyManagerDuty->id,
            'dutiable_id' => makeUser(test()->tenant)->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        return collect(
            asUser(test()->dutyManager)
                ->getJson(timelineUrl('duty', test()->dutyManagerDuty->id))
                ->assertOk()
                ->json('data.rows')
        )->firstWhere('id', $row->id);
    }

    test('a term starting before 1 July belongs to the term it runs through', function (): void {
        // The whole reported symptom: elected in June 2024, so the seat is the 2024-2025
        // one even though its first three weeks fall inside the term that was ending.
        $row = timelineRow('2024-06-10', '2025-06-30');

        expect($row['cadence_id'])->toBe($this->terms[1]->id)
            ->and($row['cadence_ids'])->toBe([$this->terms[0]->id, $this->terms[1]->id]);
    });

    test('a re-elected seat lists every term it covers', function (): void {
        $row = timelineRow('2023-09-01', '2026-06-30');

        expect($row['cadence_ids'])->toBe($this->terms->pluck('id')->all());
    });

    test('an open-ended seat reaches the terms that have not started yet', function (): void {
        $row = timelineRow('2023-09-01', null);

        expect($row['cadence_ids'])->toBe($this->terms->pluck('id')->all())
            // No "most" to measure once the end is open, so the term it began in is the answer;
            // greatest-overlap would file every sitting member under the newest term instead.
            ->and($row['cadence_id'])->toBe($this->terms[0]->id);
    });

    test('a period outside every term claims none of them', function (): void {
        // The old nearest-start fallback swept these into whichever term began closest,
        // which is what stacked years of history onto the earliest one.
        $row = timelineRow('2019-09-01', '2020-06-30');

        expect($row['cadence_ids'])->toBe([])
            ->and($row['cadence_id'])->toBe($this->terms[0]->id);
    });
});

/**
 * A bar shows a period and nothing else, so these per-assignment overrides have to be
 * flagged — they are precisely what a merge or a delete would take with it.
 */
describe('per-assignment extras', function (): void {
    // DutiableFactory fills these at random, so they are nulled explicitly here — the
    // point of the test is the empty case, not whichever one faker rolled.
    test('a row that is only a period reports no extras', function (): void {
        $row = Dutiable::factory()->create([
            'duty_id' => $this->dutyManagerDuty->id,
            'dutiable_id' => makeUser($this->tenant)->id,
            'start_date' => '2024-07-01',
            'additional_email' => null,
            'additional_photo' => null,
            'description' => null,
            'study_program_ids' => null,
            'use_original_duty_name' => false,
        ]);

        $payload = collect(
            asUser($this->dutyManager)
                ->getJson(timelineUrl('duty', $this->dutyManagerDuty->id))
                ->assertOk()
                ->json('data.rows')
        )->firstWhere('id', $row->id);

        expect($payload['extras'])->toBeNull();
    });

    test('an overridden email, programme and description are all reported', function (): void {
        $program = StudyProgram::factory()->create(['name' => 'Programų sistemos']);

        $row = Dutiable::factory()->create([
            'duty_id' => $this->dutyManagerDuty->id,
            'dutiable_id' => makeUser($this->tenant)->id,
            'start_date' => '2024-07-01',
            'additional_email' => 'pirmininkas@vusa.lt',
            'study_program_ids' => [$program->id],
            'study_degrees' => ['MA'],
            'description' => '<p>Atstovauja MIF studentams</p>',
            'additional_photo' => null,
            'use_original_duty_name' => false,
        ]);

        $payload = collect(
            asUser($this->dutyManager)
                ->getJson(timelineUrl('duty', $this->dutyManagerDuty->id))
                ->assertOk()
                ->json('data.rows')
        )->firstWhere('id', $row->id);

        expect($payload['extras']['email'])->toBe('pirmininkas@vusa.lt')
            ->and($payload['extras']['study_program'])->toBe('Programų sistemos, Visos magistrantūros')
            // Tags stripped: the chart shows a tooltip, not rendered rich text.
            ->and($payload['extras']['description'])->toBe('Atstovauja MIF studentams');
    });

    test('a reader who cannot edit a term sees no notes and no alternate email of an ended term', function (): void {
        $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->first();
        $duty = Duty::factory()->for(Institution::factory()->create(['tenant_id' => $otherTenant->id]))->create();
        $row = Dutiable::factory()->create([
            'duty_id' => $duty->id,
            'dutiable_id' => User::factory()->create()->id,
            'start_date' => '2024-07-01',
            'end_date' => '2025-06-30',
            'additional_email' => 'buves@vusa.lt',
            'study_program_note' => ['lt' => '1 grupė', 'en' => 'Group 1'],
            'description' => '<p>Vidinė pastaba</p>',
        ]);
        $reader = makeUser($otherTenant);
        $reader->givePermissionTo('duties.read.padalinys');

        $payload = collect(asUser($reader)
            ->getJson(timelineUrl('duty', $duty->id, ['include_ended' => true]))
            ->assertOk()
            ->json('data.rows'))->firstWhere('id', $row->id);

        expect($payload['editable'])->toBeFalse()
            ->and($payload['extras'] ?? [])->not->toHaveKey('email')
            ->and($payload['extras']['study_program_note'])->toBe('1 grupė')
            ->and($payload['extras'] ?? [])->not->toHaveKey('description');
    });

    test('concurrent terms with different study programme notes on a study-programme duty do not trigger an overlap error', function (): void {
        $duty = Duty::factory()->for($this->institution)->create(['contacts_grouping' => 'study_program']);
        $user = makeUser($this->tenant);
        $program = StudyProgram::factory()->for($this->tenant)->create();

        $first = Dutiable::factory()->forDuty($duty)->forUser($user)->withStudyProgram($program)->create([
            'start_date' => '2025-09-01',
            'end_date' => null,
            'study_program_note' => ['lt' => '1 grupė', 'en' => 'Group 1'],
        ]);
        $second = Dutiable::factory()->forDuty($duty)->forUser($user)->withStudyProgram($program)->create([
            'start_date' => '2025-09-01',
            'end_date' => null,
            'study_program_note' => ['lt' => '2 grupė', 'en' => 'Group 2'],
        ]);

        $diagnostics = asUser($this->dutyManager)
            ->getJson(timelineUrl('duty', $duty->id))
            ->assertOk()
            ->json('data.diagnostics');

        expect(collect($diagnostics)->where('kind', 'overlap')->all())->toBe([])
            ->and([$first->id, $second->id])->toHaveCount(2);
    });

    test('the study programme note rides along with the programme', function (): void {
        $row = Dutiable::factory()->create([
            'duty_id' => $this->dutyManagerDuty->id,
            'dutiable_id' => makeUser($this->tenant)->id,
            'start_date' => '2024-07-01',
            'study_program_note' => ['lt' => '1 grupė', 'en' => 'Group 1'],
        ]);

        $payload = collect(
            asUser($this->dutyManager)
                ->getJson(timelineUrl('duty', $this->dutyManagerDuty->id))
                ->assertOk()
                ->json('data.rows')
        )->firstWhere('id', $row->id);

        expect($payload['extras']['study_program_note'])->toBe('1 grupė');
    });
});

test('timeline rows retain holder pronouns and each source assignment override', function (): void {
    $holder = makeUser($this->tenant);
    $holder->update(['pronouns' => ['lt' => 'ji/jos', 'en' => 'she/her']]);
    $source = Dutiable::factory()->create([
        'duty_id' => $this->dutyManagerDuty->id, 'dutiable_id' => $holder->id,
        'start_date' => '2024-01-01', 'use_original_duty_name' => true,
    ]);
    $derived = Dutiable::factory()->create([
        'duty_id' => $this->dutyManagerDuty->id, 'dutiable_id' => $holder->id,
        'via_dutiable_id' => $source->id, 'start_date' => '2024-01-01', 'use_original_duty_name' => false,
    ]);

    $response = asUser($this->dutyManager)->getJson(route('api.v1.admin.dutiableTimeline.index', [
        'scope' => 'user', 'scope_id' => $holder->id,
    ]))->assertOk();
    $row = collect($response->json('data.rows'))->firstWhere('id', $derived->id);

    expect($row['holder_pronouns'])->toBe(['lt' => 'ji/jos', 'en' => 'she/her'])
        ->and($row['use_original_duty_name'])->toBeFalse()
        ->and($row['source']['use_original_duty_name'])->toBeTrue();
});
