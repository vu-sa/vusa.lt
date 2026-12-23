<?php

use App\Enums\InstitutionScope;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Settings\AtstovavimasSettings;
use App\Settings\RepMetricSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\CallQueuedClosure;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->admin = makeAdminUser($this->tenant);

    // Clear any cached settings
    app()->forgetInstance(AtstovavimasSettings::class);
});

describe('student representative root type', function (): void {
    test('a super admin can update it and a regular user cannot', function (): void {
        $type = InstitutionType::query()->firstOrFail();

        asUser($this->user)->post(route('settings.atstovavimas.update'), [
            'student_rep_root_type_id' => $type->id,
        ])->assertForbidden();

        asUser($this->admin)->post(route('settings.atstovavimas.update'), [
            'student_rep_root_type_id' => $type->id,
        ])->assertRedirect();

        app()->forgetInstance(AtstovavimasSettings::class);

        expect(app(AtstovavimasSettings::class)->student_rep_root_type_id)->toBe($type->id);
    });

    test('clearing the root matches no types even when the former default slug exists', function (): void {
        $root = InstitutionType::query()->where('slug', 'studentu-atstovu-organas')->firstOrFail();
        $settings = app(AtstovavimasSettings::class);
        $settings->student_rep_root_type_id = $root->id;
        $settings->save();
        AtstovavimasSettings::clearStudentRepTypeCache();

        expect($settings->getStudentRepInstitutionTypeIds())->toContain($root->id)
            ->and($settings->getStudentRepInstitutionTypeSlugs())->toContain($root->slug);

        asUser($this->admin)->post(route('settings.atstovavimas.update'), [
            'student_rep_root_type_id' => null,
        ])->assertSessionHasNoErrors()->assertRedirect();

        app()->forgetInstance(AtstovavimasSettings::class);
        $settings = app(AtstovavimasSettings::class);

        expect($settings->getStudentRepRootType())->toBeNull()
            ->and($settings->getStudentRepInstitutionTypeIds())->toBeEmpty()
            ->and($settings->getStudentRepInstitutionTypeSlugs())->toBeEmpty();
    });

    test('an unknown root type is rejected', function (): void {
        asUser($this->admin)->post(route('settings.atstovavimas.update'), [
            'student_rep_root_type_id' => 999999,
        ])->assertSessionHasErrors('student_rep_root_type_id');
    });

    test('changing the root type queues a post-response reindex of public institutions', function (): void {
        Bus::fake();
        $type = InstitutionType::query()->firstOrFail();

        asUser($this->admin)->post(route('settings.atstovavimas.update'), [
            'student_rep_root_type_id' => $type->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        Bus::assertDispatchedAfterResponse(CallQueuedClosure::class);
    });

    test('saving without changing the root type does not trigger a reindex', function (): void {
        $type = InstitutionType::query()->firstOrFail();
        $settings = app(AtstovavimasSettings::class);
        $settings->student_rep_root_type_id = $type->id;
        $settings->save();

        Bus::fake();

        asUser($this->admin)->post(route('settings.atstovavimas.update'), [
            'student_rep_root_type_id' => $type->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        Bus::assertNothingDispatched();
    });
});

describe('counted institution scopes', function (): void {
    test('a settings manager saves which bodies the metrics count', function (): void {
        asUser($this->admin)->post(route('settings.atstovavimas.update'), ['counted_institution_scopes' => ['vu', 'national']])
            ->assertSessionHasNoErrors();

        app()->forgetInstance(RepMetricSettings::class);

        expect(app(RepMetricSettings::class)->countedInstitutionScopes())->toBe([InstitutionScope::University, InstitutionScope::National]);
    });

    test('at least one known scope is required', function (array $scopes, string $error): void {
        asUser($this->admin)->post(route('settings.atstovavimas.update'), ['counted_institution_scopes' => $scopes])
            ->assertSessionHasErrors($error);
    })->with([
        'empty' => [[], 'counted_institution_scopes'],
        'unknown' => [['vu', 'galaxy'], 'counted_institution_scopes.1'],
    ]);
});

describe('institution types shown individually in statistics', function (): void {
    test('a settings manager can save and clear the selected types', function (): void {
        $type = InstitutionType::factory()->create();

        asUser($this->admin)->post(route('settings.atstovavimas.update'), [
            'per_body_type_ids' => [(string) $type->id],
        ])->assertSessionHasNoErrors()->assertRedirect();

        app()->forgetInstance(AtstovavimasSettings::class);
        expect(app(AtstovavimasSettings::class)->per_body_type_ids)->toBe([$type->id]);

        asUserWithInertia($this->admin)->get(route('settings.atstovavimas.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('per_body_type_ids', [$type->id])
                ->etc());

        asUser($this->admin)->post(route('settings.atstovavimas.update'), [
            'per_body_type_ids' => null,
        ])->assertSessionHasNoErrors()->assertRedirect();

        app()->forgetInstance(AtstovavimasSettings::class);
        expect(app(AtstovavimasSettings::class)->per_body_type_ids)->toBeEmpty();
    });

    test('a settings manager chooses which types look after study programmes', function (): void {
        $type = InstitutionType::factory()->create();
        $child = InstitutionType::factory()->create(['parent_id' => $type->id]);

        asUser($this->admin)->post(route('settings.atstovavimas.update'), [
            'study_program_committee_type_ids' => [(string) $type->id],
        ])->assertSessionHasNoErrors()->assertRedirect();

        app()->forgetInstance(AtstovavimasSettings::class);
        expect(app(AtstovavimasSettings::class)->studyProgramCommitteeTypeIds())->toBe([$type->id, $child->id]);

        asUser($this->admin)->post(route('settings.atstovavimas.update'), ['study_program_committee_type_ids' => [999999]])
            ->assertSessionHasErrors('study_program_committee_type_ids.0');
    });

    test('an unknown or deleted institution type is rejected', function (): void {
        $deleted = InstitutionType::factory()->create();
        $deleted->delete();

        asUser($this->admin)->post(route('settings.atstovavimas.update'), [
            'per_body_type_ids' => [999999, $deleted->id],
        ])->assertSessionHasErrors(['per_body_type_ids.0', 'per_body_type_ids.1']);
    });
});

describe('atstovavimas settings page access', function (): void {
    test('super admin can access atstovavimas settings page', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('settings.atstovavimas.edit'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings/EditAtstovavimasSettings')
                ->has('student_rep_root_type_id')
            );
    });

    test('regular user cannot access atstovavimas settings page', function (): void {
        asUser($this->user)
            ->get(route('settings.atstovavimas.edit'))
            ->assertStatus(403);
    });
});

describe('permission-based tenant visibility', function (): void {
    test('user with institutions.read.padalinys permission sees tenant tab', function (): void {
        // Give user the permission via their duty's role
        $permission = Permission::firstOrCreate(['name' => 'institutions.read.padalinys', 'guard_name' => 'web']);
        $duty = $this->user->current_duties->first();
        $role = Role::firstOrCreate(['name' => 'Institution Reader Test', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $duty->assignRole($role);

        asUserWithInertia($this->user)
            ->get(route('dashboard.atstovavimas.padaliniai'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/ShowAtstovavimasPadaliniai')
                ->where('statsTenants', function ($tenants) {
                    $collection = collect($tenants);

                    // User with permission should have available tenants
                    return $collection->isNotEmpty() &&
                           $collection->contains(fn ($t) => $t['id'] == $this->tenant->id);
                })
            );
    });

    test('user without read permission only sees assigned institutions', function (): void {
        // Create additional institution in the same tenant
        $extraInstitution = Institution::factory()->for($this->tenant)->create();

        // Regular user's assigned institution
        $userInstitutionId = $this->user->current_duties->first()->institution_id;

        asUserWithInertia($this->user)
            ->get(route('dashboard.atstovavimas'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/ShowAtstovavimas')
                ->where('userInstitutions', function ($institutions) use ($userInstitutionId, $extraInstitution) {
                    $collection = collect($institutions);

                    // Regular user should NOT see the extra institution (not assigned via duty)
                    return $collection->doesntContain(fn ($inst) => $inst['id'] == $extraInstitution->id) &&
                           $collection->contains(fn ($inst) => $inst['id'] == $userInstitutionId);
                })
                ->where('canViewTenantOverview', true)
            );
    });

    test('user with permission in one tenant only sees that tenant', function (): void {
        // Give user the permission via their duty's role
        $permission = Permission::firstOrCreate(['name' => 'institutions.read.padalinys', 'guard_name' => 'web']);
        $duty = $this->user->current_duties->first();
        $role = Role::firstOrCreate(['name' => 'Institution Reader Test', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $duty->assignRole($role);

        // Create a second tenant with an institution
        $otherTenant = Tenant::factory()->create(['type' => 'padalinys']);
        $otherInstitution = Institution::factory()->for($otherTenant)->create();

        asUserWithInertia($this->user)
            ->get(route('dashboard.atstovavimas.padaliniai'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/ShowAtstovavimasPadaliniai')
                ->where('statsTenants', function ($tenants) use ($otherTenant) {
                    $collection = collect($tenants);

                    // Should not include the other tenant
                    return $collection->doesntContain(fn ($t) => $t['id'] == $otherTenant->id) &&
                           $collection->contains(fn ($t) => $t['id'] == $this->tenant->id);
                })
            );
    });
});
