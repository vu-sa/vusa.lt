<?php

use App\Enums\InstitutionScope;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Services\InstitutionScopeResolver;
use App\Services\RepStatisticsScope;
use App\Settings\RepMetricSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

function scopeResolver(): InstitutionScopeResolver
{
    return app(InstitutionScopeResolver::class);
}

test('a type takes the scope declared on its nearest ancestor', function (): void {
    $root = InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create();
    $child = InstitutionType::factory()->withGovernanceScope()->create(['parent_id' => $root->id]);
    $grandchild = InstitutionType::factory()->withGovernanceScope()->create(['parent_id' => $child->id]);

    expect($child->governanceScope())->toBe(InstitutionScope::University)
        ->and($grandchild->governanceScope())->toBe(InstitutionScope::University)
        ->and($child->ownGovernanceScope())->toBeNull();
});

test('a child type declaring its own scope beats its parent', function (): void {
    $root = InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create();
    $child = InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa)->create(['parent_id' => $root->id]);
    $grandchild = InstitutionType::factory()->withGovernanceScope()->create(['parent_id' => $child->id]);

    expect($child->governanceScope())->toBe(InstitutionScope::Vusa)
        ->and($grandchild->governanceScope())->toBe(InstitutionScope::Vusa);
});

test('a type tree declaring nothing resolves to no scope', function (): void {
    $root = InstitutionType::factory()->withGovernanceScope()->create();
    $child = InstitutionType::factory()->withGovernanceScope()->create(['parent_id' => $root->id]);

    expect(scopeResolver()->forType($child->id))->toBeNull();
});

test('an institution takes the scope of its first typed ancestor', function (): void {
    $root = InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa)->create();
    $child = InstitutionType::factory()->withGovernanceScope()->create(['parent_id' => $root->id]);

    $institution = Institution::factory()->create();
    $institution->types()->attach($child->id);

    expect($institution->fresh()->governance_scope)->toBe(InstitutionScope::Vusa);
});

test('an institution with both a VU SA type and an external one counts as external', function (): void {
    $institution = Institution::factory()->create();
    $institution->types()->attach([
        InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa)->create()->id,
        InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create()->id,
    ]);

    expect($institution->fresh()->governance_scope)->toBe(InstitutionScope::University);
});

test('an institution with no types falls back to the university scope', function (): void {
    $institution = Institution::factory()->create();

    expect($institution->governance_scope)->toBe(InstitutionScopeResolver::DEFAULT)
        ->and(InstitutionScopeResolver::DEFAULT)->toBe(InstitutionScope::University);
});

test('saving a type invalidates the resolved scope map', function (): void {
    $type = InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create();

    expect($type->governanceScope())->toBe(InstitutionScope::University);

    $type->extra_attributes = ['governance_scope' => InstitutionScope::Vusa->value];
    $type->save();

    expect(scopeResolver()->forType($type->id))->toBe(InstitutionScope::Vusa);
});

test('national and international bodies count as external, vusa does not', function (): void {
    expect(InstitutionScope::National->isExternal())->toBeTrue()
        ->and(InstitutionScope::International->isExternal())->toBeTrue()
        ->and(InstitutionScope::University->isExternal())->toBeTrue()
        ->and(InstitutionScope::Vusa->isExternal())->toBeFalse()
        ->and(InstitutionScope::Vusa->isInternal())->toBeTrue();
});

test('the SQL scope filter keeps exactly the institutions whose candidate scopes include an asked one', function (): void {
    $vu = InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create();
    $vusa = InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa)->create();
    $national = InstitutionType::factory()->withGovernanceScope(InstitutionScope::National)->create();
    $institutions = [
        'vu' => Institution::factory()->create(),
        'vusa' => Institution::factory()->create(),
        'mixed' => Institution::factory()->create(),
        'national' => Institution::factory()->create(),
        'national_and_vu' => Institution::factory()->create(),
        'untyped' => Institution::factory()->create(),
    ];
    $institutions['vu']->types()->attach($vu);
    $institutions['vusa']->types()->attach($vusa);
    $institutions['mixed']->types()->attach([$vusa->id, $vu->id]);
    $institutions['national']->types()->attach($national);
    $institutions['national_and_vu']->types()->attach([$national->id, $vu->id]);
    scopeResolver()->flush();

    foreach ([[InstitutionScope::University], [InstitutionScope::National], [InstitutionScope::Vusa], [InstitutionScope::National, InstitutionScope::Vusa]] as $scopes) {
        $expected = collect($institutions)
            ->filter(fn (Institution $institution) => array_intersect(
                array_map(fn (InstitutionScope $scope) => $scope->value, scopeResolver()->candidateScopes($institution->fresh())),
                array_map(fn (InstitutionScope $scope) => $scope->value, $scopes),
            ) !== [])
            ->map->id->sort()->values()->all();

        $query = Institution::query()->whereKey(collect($institutions)->map->id->all());

        expect(scopeResolver()->constrainToScopes($query, $scopes)->pluck('id')->sort()->values()->all())->toBe($expected);
    }
});

test('an institution with two external types tracks periodicity when either scope is counted, as the SQL scope does', function (): void {
    $national = InstitutionType::factory()->withGovernanceScope(InstitutionScope::National)->create();
    $vu = InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create();
    $institution = Institution::factory()->create(['is_active' => true]);
    $institution->types()->attach([$national->id, $vu->id]);
    scopeResolver()->flush();

    foreach ([[InstitutionScope::University], [InstitutionScope::National]] as $counted) {
        app(RepMetricSettings::class)->counted_institution_scopes = array_map(fn (InstitutionScope $scope) => $scope->value, $counted);

        expect(RepStatisticsScope::tracksPeriodicity($institution->fresh()))->toBeTrue();
    }

    app(RepMetricSettings::class)->counted_institution_scopes = [InstitutionScope::Vusa->value];

    expect(RepStatisticsScope::tracksPeriodicity($institution->fresh()))->toBeFalse();
});
