<?php

use App\Enums\ResponsibilityPurpose;
use App\Http\Controllers\Admin\DutyResponsibilityController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Activity;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\ResponsibilityExemption;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\Tenant;
use Database\Factories\RoleFactory;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->firstOrFail();
    $this->otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
    $this->coordination = RoleFactory::forPurpose(ResponsibilityPurpose::StudentRepCoordination);

    Role::factory()->create(['name' => 'Atsakomybių valdytojas'])
        ->givePermissionTo(['duties.update.padalinys', 'duties.read.padalinys', 'roles.update.*', 'roles.read.*']);
    $this->manager = makeTenantUserWithRole('Atsakomybių valdytojas', $this->tenant);
    $this->editor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $this->member = makeUser($this->tenant);
    $this->duty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
});

function coordinationFor(Role $role, Tenant $tenant): array
{
    return ['role_id' => $role->id, 'scope_type' => 'tenant', 'scope_id' => (string) $tenant->id];
}

test('a responsibility manager grants and removes a scoped responsibility with activity records', function (): void {
    // Seeding the type grant logged one already.
    Activity::forSubject($this->coordination)->delete();

    asUser($this->manager)
        ->post(route('duties.responsibilities.store', $this->duty), coordinationFor($this->coordination, $this->tenant))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $grant = $this->duty->responsibilityGrants()->firstOrFail();

    expect($grant->scope_id)->toBe((string) $this->tenant->id)
        ->and($this->duty->roles()->pluck('roles.id')->all())->toContain($this->coordination->id);
    $this->assertDatabaseHas('activity_log', ['subject_type' => 'role', 'subject_id' => $this->coordination->id, 'causer_id' => $this->manager->id, 'event' => 'relation_updated']);

    $created = Activity::forSubject($this->coordination)->forEvent('relation_updated')->sole();
    expect($created->properties->get('grant'))->toBe($grant->only(['id', 'grantee_type', 'grantee_id', 'scope_type', 'scope_id']))
        ->and($created->properties->get('attached')[0]['id'])->toBe($grant->id);

    asUser($this->manager)
        ->post(route('duties.responsibilities.store', $this->duty), coordinationFor($this->coordination, $this->tenant))
        ->assertSessionHasNoErrors();
    expect(Activity::forSubject($this->coordination)->forEvent('relation_updated')->count())->toBe(1);

    asUser($this->manager)
        ->delete(route('duties.responsibilities.destroy', [$this->duty, $grant->id]))
        ->assertRedirect();

    $deleted = Activity::forSubject($this->coordination)->forEvent('relation_updated')->latest('id')->firstOrFail();
    expect($deleted->properties->get('detached')[0]['id'])->toBe($grant->id)
        ->and($deleted->properties->get('attached'))->toBe([])
        ->and(Activity::forSubject($this->coordination)->forEvent('relation_updated')->count())->toBe(2)
        ->and($this->duty->responsibilityGrants()->exists())->toBeFalse()
        ->and($this->duty->roles()->exists())->toBeFalse();
    $this->assertDatabaseHas('activity_log', ['subject_type' => 'role', 'subject_id' => $this->coordination->id, 'causer_id' => $this->manager->id, 'event' => 'relation_updated']);
});

test('a duty editor may pass on a responsibility they hold, but nothing beyond it', function (): void {
    $theirs = Role::query()->where('name', ResponsibilitySeeder::UNIT_COMMUNICATION)->firstOrFail();
    $wider = Role::factory()->create();
    $widerGrant = ResponsibilityGrant::factory()->forDuty($this->duty)->of($wider)->create();

    asUser($this->editor)
        ->post(route('duties.responsibilities.store', $this->duty), ['role_id' => $theirs->id])
        ->assertSessionHasNoErrors();

    asUser($this->editor)
        ->post(route('duties.responsibilities.store', $this->duty), ['role_id' => $this->coordination->id, 'scope_type' => 'tenant', 'scope_id' => (string) $this->tenant->id])
        ->assertSessionHasErrors('role_id');

    asUser($this->editor)
        ->delete(route('duties.responsibilities.destroy', [$this->duty, $widerGrant->id]))
        ->assertForbidden();

    expect($this->duty->responsibilityGrants()->pluck('role_id')->all())->toEqualCanonicalizing([$theirs->id, $wider->id]);
});

test('rejects an array as a responsibility grant id field', function (string $field): void {
    $payload = coordinationFor($this->coordination, $this->tenant);
    $payload[$field] = [$payload[$field]];

    asUser($this->manager)->postJson(route('duties.responsibilities.store', $this->duty), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with(['role_id', 'scope_id']);

test('the super admin role can never be granted to a duty', function (): void {
    $superAdmin = Role::findByName(config('permission.super_admin_role_name'));

    asUser(makeAdminUser($this->tenant))
        ->post(route('duties.responsibilities.store', $this->duty), ['role_id' => $superAdmin->id])
        ->assertSessionHasErrors('role_id');
});

test('a member without duty update permission cannot add or remove responsibilities', function (): void {
    $grant = ResponsibilityGrant::factory()->forDuty($this->duty)->forTenant($this->tenant)->create();

    asUser($this->member)
        ->post(route('duties.responsibilities.store', $this->duty), coordinationFor($this->coordination, $this->tenant))
        ->assertForbidden();

    asUser($this->member)
        ->delete(route('duties.responsibilities.destroy', [$this->duty, $grant->id]))
        ->assertForbidden();

    expect($grant->fresh())->not->toBeNull();
});

test('a scope must fit the purpose and stay within the manager\'s padaliniai', function (): void {
    asUser($this->manager)
        ->post(route('duties.responsibilities.store', $this->duty), coordinationFor($this->coordination, $this->otherTenant))
        ->assertSessionHasErrors('scope_id');

    asUser($this->manager)
        ->post(route('duties.responsibilities.store', $this->duty), [...coordinationFor($this->coordination, $this->tenant), 'scope_type' => 'role'])
        ->assertSessionHasErrors('scope_type');

    asUser($this->manager)
        ->post(route('duties.responsibilities.store', $this->duty), coordinationFor(Role::factory()->create(), $this->tenant))
        ->assertSessionHasErrors(['scope_type', 'scope_id']);

    expect($this->duty->responsibilityGrants()->exists())->toBeFalse();
});

test('a grant id under another duty returns 404', function (): void {
    $otherDuty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
    $grant = ResponsibilityGrant::factory()->forDuty($otherDuty)->forTenant($this->tenant)->create();

    asUser($this->manager)
        ->delete(route('duties.responsibilities.destroy', [$this->duty, $grant->id]))
        ->assertNotFound();

    expect($grant->fresh())->not->toBeNull();
});

test('the duty page defers its responsibilities, labelling those it gets through its type', function (): void {
    $type = DutyType::factory()->create();
    $this->duty->types()->attach($type);
    $typeRole = Role::factory()->create();
    ResponsibilityGrant::factory()->forDutyType($type)->of($typeRole)->create();
    ResponsibilityGrant::factory()->forDuty($this->duty)->forTenant($this->tenant)->create();

    asUserWithInertia($this->manager)
        ->get(route('duties.show', $this->duty))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('responsibilities')
            ->missing('responsibilityOptions')
            ->loadDeferredProps('dutyPanels', fn (Assert $deferred) => $deferred
                ->has('responsibilities.items', 2)
                ->where('responsibilities.items.0.purpose', 'student_rep_coordination')
                ->where('responsibilities.items.1.source', 'duty_type')
                ->where('responsibilities.items.1.role_id', $typeRole->id)
                ->where('responsibilities.items.0.can_exempt', false)
                ->where('responsibilities.items.1.exempt', false)
                ->where('responsibilities.items.1.can_exempt', true)
                ->whereType('responsibilities.items.0.id', 'string')
                ->whereType('responsibilities.items.0.role_id', 'string')
                ->whereType('responsibilities.items.0.title', 'string')
                ->whereType('responsibilities.items.0.description', 'string|null')
                ->whereType('responsibilities.items.0.purpose', 'string')
                ->whereType('responsibilities.items.0.purpose_label', 'string')
                ->whereType('responsibilities.items.0.source', 'string')
                ->where('responsibilities.items.0.source_name', null)
                ->where('responsibilities.items.0.scope_type', 'tenant')
                ->whereType('responsibilities.items.0.scope_name', 'string')
                ->whereType('responsibilities.items.0.missing_permissions', 'array')
                ->where('responsibilities.items.1.purpose', null))
            ->reloadOnly('responsibilityOptions', fn (Assert $options) => $options
                ->whereType('responsibilityOptions.responsibilities.0.id', 'string')
                ->whereType('responsibilityOptions.responsibilities.0.title', 'string')
                ->whereType('responsibilityOptions.responsibilities.0.description', 'string|null')
                ->whereType('responsibilityOptions.responsibilities.0.purpose_label', 'string|null')
                ->whereType('responsibilityOptions.responsibilities.0.scopes', 'array')
                ->whereType('responsibilityOptions.tenants.0.id', 'integer')
                ->whereType('responsibilityOptions.tenants.0.shortname', 'string')
                ->whereType('responsibilityOptions.types', 'array')
                ->whereType('responsibilityOptions.institutions', 'array')));

    asUser($this->member)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
            'X-Inertia-Partial-Component' => 'Admin/People/ShowDuty',
            'X-Inertia-Partial-Data' => 'responsibilityOptions',
        ])
        ->get(route('duties.show', $this->duty))
        ->assertRedirect()
        ->assertSessionHas('error');
});

test('duty responsibility descriptions use the current locale with Lithuanian fallback', function (): void {
    $role = Role::factory()->create(['description' => ['lt' => 'Padėk atstovams.', 'en' => 'Help representatives.']]);
    ResponsibilityGrant::factory()->forDuty($this->duty)->of($role)->create();

    app()->setLocale('en');
    $payload = DutyResponsibilityController::payload($this->duty);
    expect($payload['items'][0]['description'])->toBe('Help representatives.');

    $role->setTranslations('description', ['lt' => 'Padėk atstovams.', 'en' => ''])->save();
    $payload = DutyResponsibilityController::payload($this->duty->fresh());
    expect($payload['items'][0]['description'])->toBe('Padėk atstovams.');

    $role->setTranslations('description', ['lt' => '', 'en' => ''])->save();
    $payload = DutyResponsibilityController::payload($this->duty->fresh());
    expect($payload['items'][0]['description'])->toBeNull();
});

test('exempts all inherited rows for a role and applying it again restores their projection', function (): void {
    $parent = DutyType::factory()->create();
    $type = DutyType::factory()->create(['parent_id' => $parent->id]);
    $this->duty->types()->attach($type);
    ResponsibilityGrant::factory()->forDutyType($parent)->forOwnTenant()->create();
    ResponsibilityGrant::factory()->forWholeInstitution($this->duty->institution)->forOwnTenant()->create();
    $data = ['role_id' => $this->coordination->id];

    asUser($this->manager)->post(route('duties.responsibilities.exempt', $this->duty), $data)
        ->assertRedirect()->assertSessionHasNoErrors();

    expect($this->duty->roles()->whereKey($this->coordination->id)->exists())->toBeFalse();
    $exemption = $this->duty->responsibilityExemptions()->sole();
    $activity = Activity::forSubject($this->coordination)->where('properties->relation', 'exemptions')->sole();
    expect($activity->properties->get('attached')[0]['id'])->toBe($exemption->id);

    asUserWithInertia($this->manager)->get(route('duties.show', $this->duty))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps('dutyPanels', fn (Assert $deferred) => $deferred
            ->has('responsibilities.items', 2)
            ->where('responsibilities.items.0.exempt', true)
            ->where('responsibilities.items.0.can_exempt', true)
            ->where('responsibilities.items.0.missing_permissions', [])
            ->where('responsibilities.items.1.exempt', true)
            ->where('responsibilities.items.1.missing_permissions', [])));

    asUser($this->manager)->delete(route('duties.responsibilities.unexempt', $this->duty), $data)
        ->assertRedirect()->assertSessionHasNoErrors();

    $this->assertModelMissing($exemption);
    expect($this->duty->roles()->whereKey($this->coordination->id)->exists())->toBeTrue();
    $activity = Activity::forSubject($this->coordination)->where('properties->relation', 'exemptions')->latest('id')->firstOrFail();
    expect($activity->properties->get('detached')[0]['id'])->toBe($exemption->id);
});

test('a duty editor cannot exempt or reapply a responsibility they cannot grant', function (): void {
    ResponsibilityGrant::factory()->forWholeInstitution($this->duty->institution)->forOwnTenant()->create();
    $data = ['role_id' => $this->coordination->id];
    expect($this->editor->can('update', $this->duty))->toBeTrue();

    asUser($this->editor)->post(route('duties.responsibilities.exempt', $this->duty), $data)->assertForbidden();

    $exemption = ResponsibilityExemption::factory()->for($this->duty)->for($this->coordination, 'role')->create();
    asUser($this->editor)->delete(route('duties.responsibilities.unexempt', $this->duty), $data)->assertForbidden();
    $this->assertModelExists($exemption);
});

test('rejects a direct-only role and rejects unexempting another duty through this duty', function (): void {
    ResponsibilityGrant::factory()->forDuty($this->duty)->forTenant($this->tenant)->create();
    $otherDuty = Duty::factory()->for($this->duty->institution)->create();
    $exemption = ResponsibilityExemption::factory()->for($otherDuty, 'duty')->for($this->coordination, 'role')->create();
    $data = ['role_id' => $this->coordination->id];

    asUser($this->manager)->postJson(route('duties.responsibilities.exempt', $this->duty), $data)
        ->assertUnprocessable()->assertJsonValidationErrors('role_id');
    asUser($this->manager)->deleteJson(route('duties.responsibilities.unexempt', $this->duty), $data)
        ->assertUnprocessable()->assertJsonValidationErrors('role_id');

    $this->assertModelExists($exemption);
});

test('warns before removing the acting holder’s own inherited role', function (): void {
    ResponsibilityGrant::factory()->forWholeInstitution($this->duty->institution)->forOwnTenant()->create();
    $this->manager->duties()->attach($this->duty, ['start_date' => now()->subDay()]);
    $url = route('duties.responsibilities.exempt', $this->duty);
    $data = ['role_id' => $this->coordination->id];

    asUser($this->manager)->post($url, $data)->assertRedirect()->assertSessionHas('access_change_warning');
    expect($this->duty->responsibilityExemptions()->exists())->toBeFalse()
        ->and($this->duty->roles()->whereKey($this->coordination->id)->exists())->toBeTrue();

    asUser($this->manager)->post($url, [...$data, 'acknowledge_access_change' => true])
        ->assertRedirect(route('dashboard'));
    expect($this->duty->roles()->whereKey($this->coordination->id)->exists())->toBeFalse();
});

test('an archived duty locks both exemption actions', function (): void {
    ResponsibilityGrant::factory()->forWholeInstitution($this->duty->institution)->forOwnTenant()->create();
    $exemption = ResponsibilityExemption::factory()->for($this->duty)->for($this->coordination, 'role')->create();
    $this->duty->forceFill(['archived_at' => now()])->save();
    $data = ['role_id' => $this->coordination->id];
    $admin = makeAdminUser($this->tenant);

    asUser($admin)->post(route('duties.responsibilities.exempt', $this->duty), $data)->assertForbidden();
    asUser($admin)->delete(route('duties.responsibilities.unexempt', $this->duty), $data)->assertForbidden();
    $this->assertModelExists($exemption);
});

test('reapplying a responsibility requires reach over every inherited scope', function (): void {
    ResponsibilityGrant::factory()->forDuty($this->editor->duties()->firstOrFail())->forTenant($this->tenant)->create();
    ResponsibilityGrant::factory()->forWholeInstitution($this->duty->institution)->forOwnTenant()->create();
    $outside = ResponsibilityGrant::factory()->forWholeInstitution($this->duty->institution)->forTenant($this->otherTenant)->create();
    $data = ['role_id' => $this->coordination->id];

    asUser($this->editor)->post(route('duties.responsibilities.exempt', $this->duty), $data)
        ->assertSessionHasNoErrors();

    asUserWithInertia($this->editor)->get(route('duties.show', $this->duty))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps('dutyPanels', fn (Assert $deferred) => $deferred
            ->has('responsibilities.items', 2)
            ->where('responsibilities.items.0.can_exempt', false)
            ->where('responsibilities.items.1.can_exempt', false)));

    $undo = route('duties.responsibilities.unexempt', $this->duty);
    asUser($this->editor)->delete($undo, $data)->assertForbidden();
    expect($this->duty->responsibilityExemptions()->exists())->toBeTrue()
        ->and($this->duty->roles()->whereKey($this->coordination->id)->exists())->toBeFalse();

    asUser(makeAdminUser($this->tenant))->delete(route('responsibilities.grants.destroy', [$this->coordination, $outside]))
        ->assertSessionHasNoErrors();

    asUserWithInertia($this->editor)->get(route('duties.show', $this->duty))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps('dutyPanels', fn (Assert $deferred) => $deferred
            ->has('responsibilities.items', 1)
            ->where('responsibilities.items.0.can_exempt', true)));

    asUser($this->editor)->delete($undo, $data)->assertSessionHasNoErrors();
    expect($this->duty->responsibilityExemptions()->exists())->toBeFalse()
        ->and($this->duty->roles()->whereKey($this->coordination->id)->exists())->toBeTrue();
});
