<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeAdminUser($this->tenant);
    $this->duty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();

    $this->check = fn (string $method, string $url, array $data, string $only): TestResponse => asUser($this->admin)
        ->withHeaders(['Precognition' => 'true', 'Precognition-Validate-Only' => $only])
        ->json($method, $url, $data);
});

test('a live check reports a taken value and never creates the record', function (string $route, string $model, string $field, Closure $payload): void {
    $taken = $payload->call($this, true);
    $free = $payload->call($this, false);
    $count = $model::query()->count();

    ($this->check)('POST', route($route), $taken, $field)->assertUnprocessable()->assertOnlyJsonValidationErrors($field);
    ($this->check)('POST', route($route), $free, $field)->assertNoContent()->assertHeader('Precognition-Success', 'true');

    expect($model::query()->count())->toBe($count);
})->with([
    'user email' => ['users.store', User::class, 'email', fn (bool $taken): array => [
        'email' => $taken ? User::factory()->create()->email : 'laisvas@stud.vu.lt',
    ]],
    'institution name' => ['institutions.store', Institution::class, 'name.lt', fn (bool $taken): array => [
        'name' => ['lt' => $taken ? $this->duty->institution->getTranslation('name', 'lt') : 'Dar nesukurta taryba'],
        'tenant_id' => $this->tenant->id,
    ]],
    'study programme code' => ['studyPrograms.store', StudyProgram::class, 'state_code', fn (bool $taken): array => [
        'state_code' => $taken ? StudyProgram::factory()->forTenant($this->tenant)->create(['state_code' => '6121BX004'])->state_code : '6121BX999',
        'tenant_id' => $this->tenant->id,
    ]],
    'person already on the duty' => ['dutiables.store', Dutiable::class, 'user_id', function (bool $taken): array {
        $user = User::factory()->create();
        if ($taken) {
            Dutiable::factory()->forDuty($this->duty)->forUser($user)->active()->create();
        }

        return ['duty_id' => $this->duty->id, 'user_id' => $user->id, 'start_date' => today()->toDateString()];
    }],
]);

test('a live check of a term reports reversed dates and changes nothing', function (): void {
    $term = Dutiable::factory()->forDuty($this->duty)->forUser(User::factory()->create())->active()->create();
    $before = $term->fresh()->getRawOriginal();

    ($this->check)('PATCH', route('dutiables.update', $term), [
        'start_date' => today()->toDateString(), 'end_date' => today()->subYear()->toDateString(),
    ], 'end_date')->assertUnprocessable()->assertOnlyJsonValidationErrors('end_date');

    expect($term->fresh()->getRawOriginal())->toBe($before);
});

test('a live check of an institution leaves the deactivation check for saving', function (): void {
    $institution = $this->duty->institution;
    $institution->update(['is_active' => true]);
    Dutiable::factory()->forDuty($this->duty)->forUser(User::factory()->create())
        ->create(['start_date' => today()->addMonth(), 'end_date' => null]);
    $payload = [
        'name' => ['lt' => 'Naujas pavadinimas'], 'alias' => $institution->alias, 'tenant_id' => $institution->tenant_id, 'is_active' => false,
    ];

    ($this->check)('PATCH', route('institutions.update', $institution), $payload, 'name.lt')->assertNoContent();

    test()->flushHeaders();
    asUser($this->admin)->patchJson(route('institutions.update', $institution), $payload)->assertJsonValidationErrors('is_active');
});
