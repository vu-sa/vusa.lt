<?php

use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();

    $role = Role::firstOrCreate(['name' => ResponsibilitySeeder::UNIT_COMMUNICATION, 'guard_name' => 'web']);
    $role->givePermissionTo(['duties.read.padalinys', 'duties.update.padalinys', 'users.read.padalinys']);

    $this->manager = makeUser($this->tenant);
    $this->duty = $this->manager->duties()->first();
    $this->duty->assignRole(ResponsibilitySeeder::UNIT_COMMUNICATION);

    $this->holder = makeUser($this->tenant);

    $this->row = Dutiable::factory()->create([
        'duty_id' => $this->duty->id,
        'dutiable_id' => $this->holder->id,
        'start_date' => '2024-05-18',
        'end_date' => '2025-05-17',
    ]);
});

function previewTimeline(array $operations)
{
    return asUser(test()->manager)->postJson(route('api.v1.admin.dutiableTimeline.preview'), [
        'operations' => $operations,
    ]);
}

test('a guest is rejected', function (): void {
    $this->postJson(route('api.v1.admin.dutiableTimeline.preview'), [
        'operations' => [['type' => 'set_dates', 'row_ids' => [$this->row->id], 'start_date' => '2024-07-18']],
    ])->assertUnauthorized();
});

test('the preview writes nothing', function (): void {
    previewTimeline([['type' => 'set_dates', 'row_ids' => [$this->row->id], 'start_date' => '2024-11-18']])->assertOk();

    expect($this->row->fresh()->start_date->toDateString())->toBe('2024-05-18');
});

test('it reports the concrete before and after', function (): void {
    $response = previewTimeline([[
        'type' => 'set_dates', 'row_ids' => [$this->row->id],
        'start_date' => '2024-07-18', 'end_date' => '2025-07-17',
    ]])->assertOk();

    $change = collect($response->json('data.changes'))->firstWhere('row_id', $this->row->id);

    expect($change['before'])->toBe(['start_date' => '2024-05-18', 'end_date' => '2025-05-17'])
        ->and($change['after'])->toBe(['start_date' => '2024-07-18', 'end_date' => '2025-07-17'])
        ->and($change['reasons'])->toBe(['set_dates'])
        ->and($response->json('data.summary.changed'))->toBe(1);
});

test('a row the operations leave alone is listed as unchanged, not as a change', function (): void {
    $cadence = Cadence::factory()->create([
        'institution_id' => null, 'start_date' => '2024-07-01', 'end_date' => '2025-06-30',
    ]);

    $response = previewTimeline([[
        'type' => 'align_to_cadence',
        'row_ids' => [$this->row->id],
        'cadence_id' => $cadence->id,
        'edges' => 'start',
        'threshold_days' => 3,
    ]])->assertOk();

    expect($response->json('data.changes'))->toBe([])
        ->and($response->json('data.unchanged_row_ids'))->toBe([$this->row->id]);
});

test('a derived row is previewed as blocked rather than dropped', function (): void {
    $derived = Dutiable::factory()->create([
        'duty_id' => $this->duty->id,
        'dutiable_id' => $this->holder->id,
        'via_dutiable_id' => $this->row->id,
        'start_date' => '2024-05-18',
    ]);

    $response = previewTimeline([[
        'type' => 'set_dates', 'row_ids' => [$derived->id], 'start_date' => '2024-06-18',
    ]])->assertOk();

    $change = collect($response->json('data.changes'))->firstWhere('row_id', $derived->id);

    expect($change['blocked'])->toBe('derived')
        ->and($response->json('data.summary.blocked'))->toBe(1)
        ->and($response->json('data.summary.changed'))->toBe(0);
});

test('a source row projects the ex-officio seats that will follow it', function (): void {
    $target = Duty::factory()->create(['institution_id' => $this->duty->institution_id]);
    $this->duty->exOfficioTargetDuties()->attach($target->id);
    $derived = Dutiable::factory()->create([
        'duty_id' => $target->id,
        'dutiable_id' => $this->holder->id,
        'via_dutiable_id' => $this->row->id,
        'start_date' => '2024-05-18',
        'end_date' => '2025-05-17',
    ]);

    $response = previewTimeline([[
        'type' => 'set_dates', 'row_ids' => [$this->row->id], 'start_date' => '2024-06-18',
    ]])->assertOk();

    $change = collect($response->json('data.changes'))->firstWhere('row_id', $this->row->id);

    expect($change['derived'])->toHaveCount(1)
        ->and($change['derived'][0]['id'])->toBe($derived->id)
        ->and($change['derived'][0]['start_date'])->toBe('2024-06-18');
});

test('touching the actor own row flags the batch as self affecting', function (): void {
    $ownRow = $this->manager->duties()->first()->pivot;

    $response = previewTimeline([[
        'type' => 'set_dates', 'row_ids' => [$ownRow->id], 'start_date' => '2024-06-18',
    ]])->assertOk();

    expect($response->json('data.self_affecting'))->toBeTrue();
});

test('someone else row is not self affecting', function (): void {
    $response = previewTimeline([[
        'type' => 'set_dates', 'row_ids' => [$this->row->id], 'start_date' => '2024-06-18',
    ]])->assertOk();

    expect($response->json('data.self_affecting'))->toBeFalse();
});

test('preview carries holder pronouns and the independent overrides of derived terms', function (): void {
    $this->holder->update(['pronouns' => ['lt' => 'ji/jos', 'en' => 'she/her']]);
    $this->row->update(['use_original_duty_name' => true]);
    Dutiable::factory()->create([
        'duty_id' => $this->duty->id, 'dutiable_id' => $this->holder->id,
        'via_dutiable_id' => $this->row->id, 'start_date' => '2024-05-18', 'use_original_duty_name' => false,
    ]);

    $response = previewTimeline([[
        'type' => 'set_dates', 'row_ids' => [$this->row->id], 'start_date' => '2024-07-18',
    ]])->assertOk();
    $change = collect($response->json('data.changes'))->firstWhere('row_id', $this->row->id);

    expect($change['holder_pronouns'])->toBe(['lt' => 'ji/jos', 'en' => 'she/her'])
        ->and($change['use_original_duty_name'])->toBeTrue()
        ->and($change['derived'][0]['use_original_duty_name'])->toBeFalse();
});

test('warns about a nested term until a staged base change joins adjacent terms', function (): void {
    $nested = Duty::factory()->for($this->duty->institution)->create(['base_duty_id' => $this->duty->id]);
    $first = $this->row;
    $first->update(['start_date' => '2024-05-19', 'end_date' => '2024-08-31']);
    $second = Dutiable::factory()->forDuty($this->duty)->forUser($this->holder)->create([
        'start_date' => '2024-09-04', 'end_date' => '2025-05-16',
    ]);
    $term = Dutiable::factory()->forDuty($nested)->forUser($this->holder)->create([
        'start_date' => '2024-05-18', 'end_date' => '2025-05-17',
    ]);

    $timeline = asUser($this->manager)->getJson(route('api.v1.admin.dutiableTimeline.index', [
        'scope' => 'duty', 'scope_id' => $nested->id,
    ]))->assertOk();
    expect(collect($timeline->json('data.diagnostics'))->firstWhere('code', 'outside_base_term')['row_ids'])
        ->toBe([$term->id]);

    $response = previewTimeline([[
        'type' => 'set_dates', 'row_ids' => [$second->id],
        'start_date' => '2024-09-01',
    ]])->assertOk();

    $before = collect($response->json('data.diagnostics_before'))->firstWhere('code', 'outside_base_term');
    expect($before['severity'])->toBe('warning')
        ->and($before['row_ids'])->toBe([$term->id])
        ->and(collect($response->json('data.diagnostics_after'))->pluck('code'))->not->toContain('outside_base_term')
        ->and($second->fresh()->start_date->toDateString())->toBe('2024-09-04');
});

test('shortening an ex-officio base term warns about the nested term in the preview', function (): void {
    $base = Duty::factory()->for($this->duty->institution)->create();
    $nested = Duty::factory()->for($this->duty->institution)->create(['base_duty_id' => $base->id]);
    $this->duty->exOfficioTargetDuties()->attach($base);
    $seat = Dutiable::factory()->forDuty($base)->forUser($this->holder)->create([
        'via_dutiable_id' => $this->row->id, 'start_date' => '2024-05-18', 'end_date' => '2025-05-17',
    ]);
    $term = Dutiable::factory()->forDuty($nested)->forUser($this->holder)->create([
        'start_date' => '2024-05-18', 'end_date' => '2025-05-17',
    ]);

    $response = previewTimeline([[
        'type' => 'set_dates', 'row_ids' => [$this->row->id], 'end_date' => '2025-03-31',
    ]])->assertOk()
        ->assertJsonPath('data.changes.0.derived.0.id', $seat->id)
        ->assertJsonPath('data.changes.0.derived.0.end_date', '2025-03-31');

    expect(collect($response->json('data.diagnostics_before'))->pluck('code'))->not->toContain('outside_base_term')
        ->and(collect($response->json('data.diagnostics_after'))->firstWhere('code', 'outside_base_term')['row_ids'])->toBe([$term->id])
        ->and($seat->fresh()->end_date->toDateString())->toBe('2025-05-17');
});

test('a projected new ex-officio base term can cover a nested term', function (): void {
    $start = today()->subWeek()->toDateString();
    $end = today()->addMonth()->toDateString();
    $this->row->update(['start_date' => today()->toDateString(), 'end_date' => $end]);
    $base = Duty::factory()->for($this->duty->institution)->create();
    $nested = Duty::factory()->for($this->duty->institution)->create(['base_duty_id' => $base->id]);
    $this->duty->exOfficioTargetDuties()->attach($base);
    $term = Dutiable::factory()->forDuty($nested)->forUser($this->holder)->create([
        'start_date' => $start, 'end_date' => $end,
    ]);

    $response = previewTimeline([[
        'type' => 'set_dates', 'row_ids' => [$this->row->id], 'start_date' => $start,
    ]])->assertOk()->assertJsonPath('data.changes.0.derived.0.id', "new:{$this->row->id}:{$base->id}");

    expect(collect($response->json('data.diagnostics_before'))->firstWhere('code', 'outside_base_term')['row_ids'])->toBe([$term->id])
        ->and(collect($response->json('data.diagnostics_after'))->pluck('code'))->not->toContain('outside_base_term')
        ->and($base->dutiables()->exists())->toBeFalse();
});
