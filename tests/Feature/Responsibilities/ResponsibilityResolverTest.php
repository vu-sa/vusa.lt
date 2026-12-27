<?php

use App\Enums\InstitutionScope;
use App\Enums\ResponsibilityPurpose;
use App\Enums\ResponsibilityScope;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\ResponsibilityExemption;
use App\Models\ResponsibilityGrant;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ResponsibilityResolver;
use Database\Factories\RoleFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->institution = Institution::factory()->for($this->tenant)->create();
});

function resolver(): ResponsibilityResolver
{
    return app(ResponsibilityResolver::class);
}

/** A duty with one current holder that coordinates the given scope. */
function coordinatorDuty(string $factoryState, mixed $scope, ?string $holderName = null): Duty
{
    $duty = Duty::factory()->for(Institution::factory()->for(Tenant::query()->first()))->create();
    ResponsibilityGrant::factory()->forDuty($duty)->{$factoryState}($scope)->create();
    User::factory()->create(['name' => $holderName ?? fake()->name()])
        ->duties()->attach($duty, ['start_date' => now()->subMonth()]);

    return $duty;
}

describe('dutiesFor', function (): void {
    test('finds the padalinys coordinator for an institution with no closer assignment', function (): void {
        $duty = coordinatorDuty('forTenant', $this->tenant);

        expect(resolver()->dutiesFor(ResponsibilityPurpose::StudentRepCoordination, $this->institution)->pluck('id')->all())->toBe([$duty->id])
            ->and(resolver()->sourceFor(ResponsibilityPurpose::StudentRepCoordination, $this->institution))->toBe(ResponsibilityScope::Tenant);
    });

    test('lets a type assignment override the padalinys, and an institution assignment override both', function (): void {
        $type = InstitutionType::factory()->withGovernanceScope()->create();
        $this->institution->types()->attach($type);
        coordinatorDuty('forTenant', $this->tenant);
        $typeDuty = coordinatorDuty('forType', $type);

        expect(resolver()->dutiesFor(ResponsibilityPurpose::StudentRepCoordination, $this->institution->fresh())->pluck('id')->all())->toBe([$typeDuty->id]);

        $institutionDuty = coordinatorDuty('forInstitution', $this->institution);
        resolver()->flush();

        expect(resolver()->dutiesFor(ResponsibilityPurpose::StudentRepCoordination, $this->institution->fresh())->pluck('id')->all())->toBe([$institutionDuty->id])
            ->and(resolver()->sourceFor(ResponsibilityPurpose::StudentRepCoordination, $this->institution->fresh()))->toBe(ResponsibilityScope::Institution);
    });

    test('reaches an institution through an ancestor of its type, but a closer type wins', function (): void {
        $parent = InstitutionType::factory()->withGovernanceScope()->create();
        $child = InstitutionType::factory()->withGovernanceScope()->create(['parent_id' => $parent->id]);
        $this->institution->types()->attach($child);
        $parentDuty = coordinatorDuty('forType', $parent);

        expect(resolver()->dutiesFor(ResponsibilityPurpose::StudentRepCoordination, $this->institution->fresh())->pluck('id')->all())->toBe([$parentDuty->id]);

        $childDuty = coordinatorDuty('forType', $child);
        resolver()->flush();

        expect(resolver()->dutiesFor(ResponsibilityPurpose::StudentRepCoordination, $this->institution->fresh())->pluck('id')->all())->toBe([$childDuty->id]);
    });

    test('names nobody for a body that is not a VU body', function (): void {
        $this->institution->types()->attach(InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa)->create());
        coordinatorDuty('forTenant', $this->tenant);

        expect(resolver()->dutiesFor(ResponsibilityPurpose::StudentRepCoordination, $this->institution->fresh()))->toBeEmpty();
    });
});

describe('usersFor', function (): void {
    test('counts only people whose term in the responsible duty is current', function (): void {
        $duty = coordinatorDuty('forTenant', $this->tenant, 'Dabartinė');
        User::factory()->create(['name' => 'Buvusi'])
            ->duties()->attach($duty, ['start_date' => now()->subYear(), 'end_date' => now()->subDay()]);

        expect(resolver()->usersFor(ResponsibilityPurpose::StudentRepCoordination, $this->institution)->pluck('name')->all())->toBe(['Dabartinė']);
    });
});

describe('institutionIdsFor', function (): void {
    test('covers the padalinys except an institution assigned to someone else', function (): void {
        $senate = Institution::factory()->for($this->tenant)->create();
        $duty = coordinatorDuty('forTenant', $this->tenant);
        coordinatorDuty('forInstitution', $senate);
        $holder = $duty->current_users()->first();

        $ids = resolver()->institutionIdsFor($holder, ResponsibilityPurpose::StudentRepCoordination);

        expect($ids)->toContain((string) $this->institution->id)
            ->and($ids)->not->toContain((string) $senate->id);
    });

    test('uses bounded queries and respects a closer type assignment', function (): void {
        $type = InstitutionType::factory()->withGovernanceScope()->create();
        $typeInstitution = Institution::factory()->for($this->tenant)->create();
        $typeInstitution->types()->attach($type);
        Institution::factory()->for($this->tenant)->count(12)->create();
        $tenantDuty = coordinatorDuty('forTenant', $this->tenant);
        coordinatorDuty('forType', $type);
        $holder = $tenantDuty->current_users()->firstOrFail();

        DB::enableQueryLog();
        DB::flushQueryLog();

        $ids = resolver()->institutionIdsFor($holder, ResponsibilityPurpose::StudentRepCoordination);
        $queryCount = count(DB::getQueryLog());

        DB::disableQueryLog();

        expect($ids)->toContain((string) $this->institution->id)
            ->not->toContain((string) $typeInstitution->id)
            ->and($queryCount)->toBeLessThan(12);
    });
});

describe('gaps', function (): void {
    test('lists padaliniai with nobody currently coordinating them', function (): void {
        $covered = $this->tenant;
        coordinatorDuty('forTenant', $covered);
        $uncovered = Tenant::query()->representational()->whereKeyNot($covered->id)->firstOrFail();

        $gaps = resolver()->gaps(ResponsibilityPurpose::StudentRepCoordination)->pluck('id');

        expect($gaps)->not->toContain($covered->id)
            ->and($gaps)->toContain($uncovered->id);
    });
});

describe('own padalinys', function (): void {
    test('a duty type grant covers each duty\'s own padalinys only', function (): void {
        $type = DutyType::factory()->create();
        $other = Tenant::query()->representational()->whereKeyNot($this->tenant->id)->firstOrFail();
        $here = Duty::factory()->for($this->institution)->create();
        $there = Duty::factory()->for(Institution::factory()->for($other))->create();
        $type->duties()->attach([$here->id, $there->id]);

        $grant = ResponsibilityGrant::factory()->forDutyType($type)->purpose(ResponsibilityPurpose::MemberRegistration)->forOwnTenant()->create();

        expect(resolver()->dutiesForTenant(ResponsibilityPurpose::MemberRegistration, $this->tenant)->pluck('id')->all())->toBe([$here->id])
            ->and(resolver()->dutiesForTenant(ResponsibilityPurpose::MemberRegistration, $other)->pluck('id')->all())->toBe([$there->id])
            ->and($grant->needsScope())->toBeFalse();
    });
});

test('a purpose granted to a parent duty type reaches the duties of its subtypes', function (): void {
    $parent = DutyType::factory()->create();
    $child = DutyType::factory()->create(['parent_id' => $parent->id]);
    $duty = Duty::factory()->for($this->institution)->create();
    $duty->types()->attach($child);
    $holder = User::factory()->create();
    $holder->duties()->attach($duty, ['start_date' => now()->subMonth()]);

    ResponsibilityGrant::factory()->forDutyType($parent)->of(RoleFactory::forPurpose(ResponsibilityPurpose::StudentRepresentation))->create();

    expect(resolver()->holdsAnywhere($holder, ResponsibilityPurpose::StudentRepresentation))->toBeTrue();
});

test('exempting one duty leaves its peers at the winning scope and exempting all of them falls back', function (): void {
    $type = DutyType::factory()->create();
    $office = Institution::factory()->for($this->tenant)->create();
    [$first, $second] = Duty::factory()->count(2)->for($office)->create()->all();
    $first->types()->attach($type);
    $second->types()->attach($type);
    $purpose = ResponsibilityPurpose::StudentRepCoordination;
    $grant = ResponsibilityGrant::factory()->forDutyType($type)->forInstitution($this->institution)->create();
    $fallback = coordinatorDuty('forTenant', $this->tenant);
    $dutyIds = fn () => resolver()->dutiesFor($purpose, $this->institution)->modelKeys();

    expect($dutyIds())->toEqualCanonicalizing([$first->id, $second->id]);
    $exemption = ResponsibilityExemption::factory()->for($first, 'duty')->for($grant->role)->create();
    expect($dutyIds())->toBe([$second->id])
        ->and(ResponsibilityGrant::dutyIdsQuery(ResponsibilityGrant::query()->whereKey($grant->id))->pluck('duty_id')->all())->toBe([$second->id]);

    ResponsibilityExemption::factory()->for($second, 'duty')->for($grant->role)->create();
    expect($dutyIds())->toBe([$fallback->id])
        ->and(resolver()->sourceFor($purpose, $this->institution))->toBe(ResponsibilityScope::Tenant);

    $direct = ResponsibilityGrant::factory()->forDuty($first)->forInstitution($this->institution)->create();
    expect($dutyIds())->toBe([$first->id]);
    $direct->delete();

    $exemption->delete();
    expect($dutyIds())->toBe([$first->id]);
});

test('an institution grant with only an exempt duty does not win its scope', function (): void {
    $office = Institution::factory()->for($this->tenant)->create();
    $duty = Duty::factory()->for($office)->create();
    $purpose = ResponsibilityPurpose::StudentRepCoordination;
    $grant = ResponsibilityGrant::factory()->forWholeInstitution($office)->forInstitution($this->institution)->create();
    $fallback = coordinatorDuty('forTenant', $this->tenant);

    $duty->delete();
    expect(resolver()->sourceFor($purpose, $this->institution))->toBe(ResponsibilityScope::Institution);
    $duty->restore();

    ResponsibilityExemption::factory()->for($duty)->for($grant->role)->create();

    expect(resolver()->dutiesFor($purpose, $this->institution)->modelKeys())->toBe([$fallback->id]);
});
