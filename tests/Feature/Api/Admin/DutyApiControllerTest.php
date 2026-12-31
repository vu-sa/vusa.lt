<?php

use App\Models\Duty;
use App\Models\DutyName;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->manager = makeUser($this->tenant);
    $this->manager->duties()->first()->assignRole(ResponsibilitySeeder::UNIT_COMMUNICATION);
    $this->plainUser = makeUser($this->tenant);
});

test('returns the same paginated duty collection contract as the first page', function (): void {
    Duty::factory()->for($this->manager->duties()->first()->institution)->count(3)->create();

    asUser($this->manager)
        ->getJson(route('api.v1.admin.duties.index', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(2, 'data.items')
        ->assertJsonPath('data.per_page', 2)
        ->assertJsonStructure(['data' => ['items', 'total', 'per_page', 'current_page', 'last_page']]);
});

test('applies the collection data-quality filter', function (): void {
    $vacant = Duty::factory()->for($this->manager->duties()->first()->institution)->create();

    asUser($this->manager)
        ->getJson(route('api.v1.admin.duties.index', ['filters' => json_encode(['data_quality' => 'vacant'])]))
        ->assertOk()
        ->assertJsonPath('data.items.0.id', $vacant->id);
});

test('filters duties by operating status and sorts by the record dates', function (): void {
    $institution = $this->manager->duties()->first()->institution;
    $stopped = Duty::factory()->for($institution)->archived()->create();

    $response = asUser($this->manager)
        ->getJson(route('api.v1.admin.duties.index', ['filters' => json_encode(['is_active' => '0'])]))
        ->assertOk();

    expect(collect($response->json('data.items'))->pluck('id')->all())->toBe([$stopped->id]);

    asUser($this->manager)
        ->getJson(route('api.v1.admin.duties.index', ['sorting' => json_encode([['id' => 'updated_at', 'desc' => true]])]))
        ->assertOk();
});

test('possible duplicates are same-institution name variants and renamed twins only', function (): void {
    $institution = $this->manager->duties()->first()->institution;
    $named = fn (string $lt, ?Institution $in = null) => Duty::factory()->for($in ?? $institution)
        ->create(['name' => ['lt' => $lt, 'en' => $lt]]);

    $masculine = $named('Komunikacijos koordinatorius');
    $feminine = $named('Komunikacijos koordinatorė');
    $secretary = $named('Sekretorius');
    $renamed = $named('Raštvedys');
    DutyName::factory()->create(['duty_id' => $renamed->id, 'name' => ['lt' => 'Sekretorė', 'en' => 'Secretary']]);
    $named('Iždininkas');
    $named('Komunikacijos koordinatorius', Institution::factory()->for($this->tenant)->create());

    $ids = asUser($this->manager)
        ->getJson(route('api.v1.admin.duties.index', ['filters' => json_encode(['data_quality' => 'possible_duplicates'])]))
        ->assertOk()
        ->json('data.items.*.id');

    expect($ids)->toEqualCanonicalizing([$masculine->id, $feminine->id, $secretary->id, $renamed->id]);
});

test('filters duties by type or no type on initial visits and refreshes', function (bool $untyped, bool $trash): void {
    $institution = $this->manager->duties()->first()->institution;
    $type = DutyType::factory()->create();
    $otherType = DutyType::factory()->create();
    $typed = Duty::factory()->for($institution)->hasAttached($type, [], 'types')->hasAttached($otherType, [], 'types')->create();
    $withoutType = Duty::factory()->for($institution)->create();
    $foreign = Duty::factory()->for(Institution::factory()->for(Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail()))->create();
    $expected = $untyped ? $withoutType : $typed;

    if ($trash) {
        $typed->delete();
        $withoutType->delete();
        $foreign->delete();
    }

    $parameters = [
        'filters' => json_encode(['duty_type_id' => $untyped ? 'none' : (string) $type->id]),
        'showDeleted' => $trash ? 'true' : 'false',
    ];
    $apiIds = asUser($this->manager)->getJson(route('api.v1.admin.duties.index', $parameters))
        ->assertOk()->json('data.items.*.id');

    expect($apiIds)->toContain($expected->id)->not->toContain($foreign->id, ($untyped ? $typed : $withoutType)->id);

    asUser($this->manager)->get(route('duties.index', $parameters))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('duties.data', fn ($items) => collect($items)->pluck('id')->all() === $apiIds)
        ->has('dutyTypes', DutyType::query()->count()));
})->with(['typed' => false, 'untyped' => true])->with(['live' => false, 'trash' => true]);

test('counts duty type facets using the same filters as the results', function (): void {
    $institution = $this->manager->duties()->first()->institution;
    $type = DutyType::factory()->create();
    Duty::factory()->for($institution)->hasAttached($type, [], 'types')->archived()->create();
    Duty::factory()->for($institution)->archived()->create();
    Duty::factory()->for($institution)->hasAttached($type, [], 'types')->create();

    asUser($this->manager)->getJson(route('api.v1.admin.duties.index', [
        'filters' => json_encode(['data_quality' => 'inactive', 'duty_type_id' => 'none']),
        'include_facets' => 'true',
        'facet_single' => json_encode(['duty_type_id']),
        'facet_values' => json_encode(['duty_type_id' => [(string) $type->id, 'none']]),
    ]))->assertOk()
        ->assertJsonPath('data.facets.duty_type_id.'.$type->id, 1)
        ->assertJsonPath('data.facets.duty_type_id.none', 1);
});

test('bypasses cached facet counts when refresh_facets is requested', function (): void {
    $institution = $this->manager->duties()->first()->institution;
    $archived = Duty::factory()->for($institution)->archived()->create();

    $params = [
        'include_facets' => 'true',
        'facet_single' => json_encode(['data_quality']),
        'facet_values' => json_encode(['data_quality' => ['inactive']]),
    ];

    asUser($this->manager)->getJson(route('api.v1.admin.duties.index', $params))
        ->assertOk()
        ->assertJsonPath('data.facets.data_quality.inactive', 1);

    $archived->forceFill(['archived_at' => null])->save();

    asUser($this->manager)->getJson(route('api.v1.admin.duties.index', [...$params, 'refresh_facets' => '1']))
        ->assertOk()
        ->assertJsonPath('data.facets.data_quality.inactive', 0);

    // The refreshed count is now cached for normal reads too.
    asUser($this->manager)->getJson(route('api.v1.admin.duties.index', $params))
        ->assertOk()
        ->assertJsonPath('data.facets.data_quality.inactive', 0);
});

test('returns 403 to a user without duty access', function (): void {
    asUser($this->plainUser)
        ->getJson(route('api.v1.admin.duties.index'))
        ->assertForbidden();
});

test('serializes live row mutation decisions on both initial visits and api refreshes', function (): void {
    $duty = Duty::factory()->for($this->manager->duties()->first()->institution)->create();
    $initial = asUserWithInertia($this->manager)->get(route('duties.index'));
    $initial->assertInertia(fn (AssertableInertia $page) => $page
        ->where('duties.data', function ($rows) use ($duty): bool {
            $row = collect($rows)->firstWhere('id', $duty->id);

            return $row['can_update'] === true && $row['can_delete'] === true;
        }));

    $rows = asUser($this->manager)->getJson(route('api.v1.admin.duties.index'))->assertOk()->json('data.items');
    $row = collect($rows)->firstWhere('id', $duty->id);
    expect($row)->toMatchArray(['can_update' => true, 'can_delete' => true]);
});

test('memberTerms returns current and past holders with avatars and enforces duty view policy', function (): void {
    $duty = Duty::factory()->for($this->manager->duties()->first()->institution)->create();
    $current = makeUser($this->tenant);
    $current->update(['name' => 'Ieva Dabartinė', 'profile_photo_path' => '/photos/ieva.jpg']);
    $former = makeUser($this->tenant);
    $former->update(['name' => 'Jonas Buvęs', 'profile_photo_path' => null]);

    $duty->users()->attach($current, ['start_date' => today()->subMonth()->toDateString(), 'end_date' => null]);
    $duty->users()->attach($former, ['start_date' => '2023-07-01', 'end_date' => '2024-06-30']);

    $response = asUser($this->manager)
        ->getJson(route('api.v1.admin.duties.memberTerms', $duty))
        ->assertOk()
        ->assertJsonPath('success', true);

    $byId = collect($response->json('data'))->keyBy('id');
    expect($byId[$current->id])->toMatchArray([
        'id' => (string) $current->id,
        'name' => 'Ieva Dabartinė',
        'profile_photo_path' => '/photos/ieva.jpg',
        'end_date' => null,
    ])->and($byId[$former->id])->toMatchArray([
        'id' => (string) $former->id,
        'name' => 'Jonas Buvęs',
        'profile_photo_path' => null,
        'start_date' => '2023-07-01',
        'end_date' => '2024-06-30',
    ]);

    asUser($this->plainUser)
        ->getJson(route('api.v1.admin.duties.memberTerms', $duty))
        ->assertForbidden();

    $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
    $foreignDuty = Duty::factory()->for(Institution::factory()->for($otherTenant)->create())->create();

    asUser($this->manager)
        ->getJson(route('api.v1.admin.duties.memberTerms', $foreignDuty))
        ->assertForbidden();
});
