<?php

use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Tenant;
use App\Models\User;
use App\Settings\MeetingSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('uses the route type when returning merge candidates', function (): void {
    $tenant = Tenant::query()->first();
    $admin = makeAdminUser($tenant);
    $source = User::factory()->create(['name' => 'Duplicate Member']);
    $candidate = User::factory()->create([
        'name' => 'Candidate Member',
        'email' => 'candidate-merge@example.com',
    ]);

    asUser($admin)
        ->getJson(route('api.v1.admin.mergeCandidates.index', [
            'type' => 'users',
            'source_ids' => [$source->id],
            'query' => 'Candidate',
        ]))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.0.id', $candidate->id)
        ->assertJsonMissing(['id' => $source->id]);
});

test('returns 422 for an unsupported route type', function (): void {
    $tenant = Tenant::query()->first();
    $admin = makeAdminUser($tenant);

    asUser($admin)
        ->getJson(route('api.v1.admin.mergeCandidates.index', [
            'type' => 'unknown',
            'source_ids' => ['source-id'],
            'query' => 'Candidate',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('type');
});

test('institution candidates report visibility changes and allow archived and tenantless sources', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $admin = makeAdminUser($tenant);
    $source = Institution::factory()->archived()->create(['tenant_id' => null, 'is_public' => false]);
    $other = Institution::factory()->for($tenant)->create();
    $public = Institution::factory()->for($tenant)->create(['alias' => 'merge-test-public', 'is_public' => true]);
    $hidden = Institution::factory()->for($tenant)->create(['alias' => 'merge-test-hidden', 'is_public' => false]);
    $archived = Institution::factory()->for($tenant)->archived()->create(['alias' => 'merge-test-archived']);
    $type = InstitutionType::factory()->create();
    $public->types()->attach($type);
    $other->types()->attach($type);
    app(MeetingSettings::class)->fill(['public_meeting_institution_type_ids' => [$type->id]])->save();
    $url = route('api.v1.admin.mergeCandidates.index', [
        'type' => 'institutions', 'source_ids' => [$source->id, $other->id], 'query' => 'merge-test',
    ]);

    $response = asUser($admin)->getJson($url)->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonMissing(['id' => $archived->id]);
    $warnings = collect($response->json('data'))->pluck('warnings', 'id');
    expect($warnings[$public->id])->toEqualCanonicalizing(['meetings_become_public', 'members_become_public', 'archived', 'no_tenant'])
        ->and($warnings[$hidden->id])->toEqualCanonicalizing(['meetings_become_hidden', 'archived', 'no_tenant']);

    $chosen = asUser($admin)->getJson(route('api.v1.admin.mergeCandidates.index', [
        'type' => 'institutions', 'source_ids' => [$source->id, $other->id], 'target_id' => $hidden->id,
    ]).'&query=')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $hidden->id);
    expect($chosen->json('data.0.warnings'))->toEqualCanonicalizing($warnings[$hidden->id]);
    asUser($admin)->getJson($url.'&target_id=')->assertOk()->assertJsonCount(2, 'data');

    $tenantless = Institution::factory()->create(['tenant_id' => null, 'is_public' => false]);
    $chosenWithoutTenant = asUser($admin)->getJson(route('api.v1.admin.mergeCandidates.index', [
        'type' => 'institutions', 'source_ids' => [$source->id, $other->id], 'target_id' => $tenantless->id,
    ]))->assertOk();
    expect($chosenWithoutTenant->json('data.0.warnings'))->toEqualCanonicalizing(['archived', 'meetings_become_hidden', 'loses_tenant']);

    $source->delete();
    asUser($admin)->getJson($url)->assertUnprocessable()->assertJsonValidationErrors('source_ids');
});
