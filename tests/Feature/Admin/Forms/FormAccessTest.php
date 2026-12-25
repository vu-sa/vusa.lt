<?php

use App\Enums\FormOptionSource;
use App\Enums\ResponsibilityPurpose;
use App\Exports\FormRegistrationsExport;
use App\Models\FieldResponse;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Registration;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Settings\FormSettings;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->centralTenant = Tenant::query()->first();
    $this->tenant = Tenant::query()
        ->whereKeyNot($this->centralTenant->id)
        ->first() ?? Tenant::factory()->create(['type' => 'padalinys']);

    // Both special forms belong to the central tenant, which is what makes the
    // ordinary tenant check fail for everyone else.
    $this->memberForm = Form::factory()->for($this->centralTenant)->create([
        'name' => ['lt' => 'Narių registracija', 'en' => 'Member registration'],
    ]);
    $this->studentRepForm = Form::factory()->for($this->centralTenant)->create([
        'name' => ['lt' => 'Atstovų registracija', 'en' => 'Student rep registration'],
    ]);
    $this->memberTenantField = FormField::factory()->for($this->memberForm)->create([
        'type' => 'enum',
        'use_model_options' => true,
        'option_source' => FormOptionSource::Tenant,
    ]);
    $this->studentInstitutionField = FormField::factory()->for($this->studentRepForm)->create([
        'type' => 'enum',
        'use_model_options' => true,
        'option_source' => FormOptionSource::Institution,
    ]);

    $formSettings = app(FormSettings::class);
    $formSettings->member_registration_form_id = $this->memberForm->id;
    $formSettings->student_rep_registration_form_id = $this->studentRepForm->id;
    $formSettings->save();
});

/** A user whose current duty receives the padalinys' member registrations. */
function makeRegistrationRecipient(Tenant $tenant): User
{
    $user = makeUser($tenant);
    $duty = $user->duties()->first();
    $duty->pivot->end_date = null;
    $duty->pivot->save();
    grantPurpose($duty, ResponsibilityPurpose::MemberRegistration, $tenant);

    return $user;
}

/**
 * A user whose duty carries the given role — the way roles are actually assigned in this app.
 */
function makeUserWithDutyRole(Tenant $tenant, Role $role): User
{
    $user = makeUser($tenant);
    $duty = $user->duties()->first();
    $duty->pivot->end_date = null;
    $duty->pivot->save();
    $duty->assignRole($role->name);

    return $user;
}

/** A user whose current duty coordinates the padalinys' student representatives. */
function makeCoordinator(Tenant $tenant): User
{
    $user = makeUser($tenant);
    $duty = $user->duties()->first();
    $duty->pivot->end_date = null;
    $duty->pivot->save();
    stripPurposePermissions(ResponsibilityPurpose::StudentRepCoordination);
    ResponsibilityGrant::factory()->forDuty($duty)->forTenant($tenant)->create();

    return $user;
}

function createInstitutionRegistration(Form $form, FormField $field, Institution $institution): Registration
{
    $registration = Registration::factory()->for($form)->create();

    FieldResponse::factory()
        ->for($registration)
        ->for($field, 'formField')
        ->create(['response' => ['value' => $institution->id]]);

    return $registration;
}

describe('member registration form access', function (): void {
    test('a holder of the member registration responsibility can view it', function (): void {
        $user = makeRegistrationRecipient($this->tenant);

        asUser($user)
            ->get(route('forms.show', $this->memberForm))
            ->assertStatus(200);
    });

    test('a user who can read forms for a tenant can still view it', function (): void {
        $user = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

        asUser($user)
            ->get(route('forms.show', $this->memberForm))
            ->assertStatus(200);
    });

    test('a plain authenticated user is now forbidden', function (): void {
        // Previously FormPolicy short-circuited to true for this form for anyone logged in.
        $user = makeUser($this->tenant);

        asUser($user)
            ->get(route('forms.show', $this->memberForm))
            ->assertStatus(403);
    });

    test('the configured recipient can open the forms index without form permissions', function (): void {
        $user = makeRegistrationRecipient($this->tenant);
        Form::factory()->for($this->centralTenant)->create();
        Form::factory()->for($this->tenant)->create();

        asUserWithInertia($user)
            ->get(route('forms.index'))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Forms/IndexForm')
                ->where('auth.can.index.form', true)
                ->where('can.create', false)
                ->has('forms.data', 1)
                ->where('forms.data.0.id', $this->memberForm->id)
                ->where('forms.data.0.can.view', true)
                ->where('forms.data.0.can.update', false)
                ->where('forms.data.0.can.delete', false)
            );
    });

    test('a tenant form reader sees tenant forms and both shared registration forms', function (): void {
        $user = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
        $tenantForm = Form::factory()->for($this->tenant)->create();
        $otherTenant = Tenant::factory()->create(['type' => 'padalinys']);
        Form::factory()->for($otherTenant)->create();

        asUserWithInertia($user)
            ->get(route('forms.index'))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->where('forms.data', function ($forms) use ($tenantForm) {
                    $ids = collect($forms)->pluck('id');

                    return $ids->contains($tenantForm->id)
                        && $ids->contains($this->memberForm->id)
                        && $ids->contains($this->studentRepForm->id)
                        && $ids->count() === 3;
                })
            );
    });
});

describe('student rep registration form access', function (): void {
    test('a coordinator of the padalinys can view it', function (): void {
        $user = makeCoordinator($this->tenant);

        asUser($user)
            ->get(route('forms.show', $this->studentRepForm))
            ->assertStatus(200);
    });

    test('a plain authenticated user is forbidden', function (): void {
        $user = makeUser($this->tenant);

        asUser($user)
            ->get(route('forms.show', $this->studentRepForm))
            ->assertStatus(403);
    });

    test('a coordinator can open the forms index without form permissions', function (): void {
        $user = makeCoordinator($this->tenant);
        Form::factory()->for($this->centralTenant)->create();
        Form::factory()->for($this->tenant)->create();

        asUserWithInertia($user)
            ->get(route('forms.index'))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->has('forms.data', 1)
                ->where('forms.data.0.id', $this->studentRepForm->id)
                ->where('forms.data.0.can.update', false)
                ->where('forms.data.0.can.delete', false)
            );
    });

    test('shows registrations only for institutions in the managed tenant', function (): void {
        $user = makeCoordinator($this->tenant);
        $managedInstitution = $user->current_duties()->first()->institution;
        $sameTenantInstitution = Institution::factory()->for($this->tenant)->create();
        $otherTenant = Tenant::factory()->create(['type' => 'padalinys']);
        $otherInstitution = Institution::factory()->for($otherTenant)->create();

        $this->studentInstitutionField->update(['order' => 2, 'type' => 'select']);
        FormField::factory()->for($this->studentRepForm)->create([
            'order' => 1, 'type' => 'string', 'use_model_options' => true, 'option_source' => FormOptionSource::Institution,
        ]);

        $managedRegistration = createInstitutionRegistration(
            $this->studentRepForm,
            $this->studentInstitutionField,
            $managedInstitution,
        );
        $sameTenantRegistration = createInstitutionRegistration(
            $this->studentRepForm,
            $this->studentInstitutionField,
            $sameTenantInstitution,
        );
        createInstitutionRegistration(
            $this->studentRepForm,
            $this->studentInstitutionField,
            $otherInstitution,
        );

        asUserWithInertia($user)
            ->get(route('forms.show', $this->studentRepForm))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->missing('registrationPanel')
                ->loadDeferredProps(fn (Assert $deferred) => $deferred
                    ->where('registrationPanel.registrations', function ($registrations) use ($managedRegistration, $sameTenantRegistration) {
                        $ids = collect($registrations)->pluck('id');

                        return $ids->contains($managedRegistration->id)
                            && $ids->contains($sameTenantRegistration->id)
                            && $ids->count() === 2;
                    })
                    ->where('registrationPanel.institutions', function ($institutions) use ($managedInstitution, $sameTenantInstitution) {
                        $ids = collect($institutions)->pluck('id');

                        return $ids->contains($managedInstitution->id)
                            && $ids->contains($sameTenantInstitution->id)
                            && $ids->count() === 2;
                    })
                )
                ->where('can.update', false)
                ->where('can.export', false)
                ->where('exportUrl', null)
            );

        asUserWithInertia($user)
            ->get(route('forms.index'))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->where('forms.data.0.registrations_count', 2)
            );
    });

    test('leaves out an institution whose type another duty coordinates', function (): void {
        $user = makeCoordinator($this->tenant);
        $ownInstitution = Institution::factory()->for($this->tenant)->create();
        $senate = Institution::factory()->for($this->tenant)->create();
        $senateType = InstitutionType::factory()->withGovernanceScope()->create();
        $senate->types()->attach($senateType);
        ResponsibilityGrant::factory()->forType($senateType)->create();

        $visible = createInstitutionRegistration($this->studentRepForm, $this->studentInstitutionField, $ownInstitution);
        createInstitutionRegistration($this->studentRepForm, $this->studentInstitutionField, $senate);

        asUserWithInertia($user)
            ->get(route('forms.show', $this->studentRepForm))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps(fn (Assert $deferred) => $deferred
                    ->has('registrationPanel.registrations', 1)
                    ->where('registrationPanel.registrations.0.id', $visible->id)
                )
            );
    });

    test('fails closed when the student representative form has no institution field', function (): void {
        $user = makeCoordinator($this->tenant);
        $this->studentInstitutionField->delete();

        asUser($user)
            ->get(route('forms.show', $this->studentRepForm))
            ->assertForbidden();
    });

    test('a super administrator still sees registrations from every tenant', function (): void {
        $managedInstitution = Institution::factory()->for($this->tenant)->create();
        $otherTenant = Tenant::factory()->create(['type' => 'padalinys']);
        $otherInstitution = Institution::factory()->for($otherTenant)->create();

        createInstitutionRegistration(
            $this->studentRepForm,
            $this->studentInstitutionField,
            $managedInstitution,
        );
        createInstitutionRegistration(
            $this->studentRepForm,
            $this->studentInstitutionField,
            $otherInstitution,
        );

        asUserWithInertia(makeAdminUser())
            ->get(route('forms.show', $this->studentRepForm))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps(fn (Assert $deferred) => $deferred->has('registrationPanel.registrations', 2))
                ->where('can.update', true)
                ->where('can.export', true)
            );
    });
});

describe('registration export visibility', function (): void {
    test('a central tenant editor exports only visible member registrations in id order', function (): void {
        $user = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->centralTenant);
        $visible = Registration::factory()->for($this->memberForm)->create();
        $hidden = Registration::factory()->for($this->memberForm)->create();
        $laterVisible = Registration::factory()->for($this->memberForm)->create();

        foreach ([$visible, $hidden, $laterVisible] as $registration) {
            FieldResponse::factory()->for($registration)->for($this->memberTenantField, 'formField')->create([
                'response' => ['value' => (string) ($registration->is($hidden) ? $this->tenant->id : $this->centralTenant->id)],
            ]);
        }

        $rows = new FormRegistrationsExport($this->memberForm, $user)->rows();

        expect(array_slice($rows, 1))->toBe([
            [$visible->id, $this->centralTenant->fullname],
            [$laterVisible->id, $this->centralTenant->fullname],
        ]);

        asUser($user)
            ->get(route('forms.export', $this->memberForm))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    });

    test('a central tenant editor exports only visible student representative registrations', function (): void {
        $user = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->centralTenant);
        $visibleInstitution = $user->duties()->first()->institution;
        $hiddenInstitution = Institution::factory()->for($this->tenant)->create();
        $visible = createInstitutionRegistration($this->studentRepForm, $this->studentInstitutionField, $visibleInstitution);
        createInstitutionRegistration($this->studentRepForm, $this->studentInstitutionField, $hiddenInstitution);

        $rows = new FormRegistrationsExport($this->studentRepForm, $user)->rows();

        expect(array_slice($rows, 1))->toBe([
            [$visible->id, $visibleInstitution->getTranslation('name', app()->getLocale())],
        ]);
    });

    test('global readers and super administrators export member registrations from every tenant', function (bool $superAdmin): void {
        $user = $superAdmin ? makeAdminUser() : makeUser($this->centralTenant);
        if (! $superAdmin) {
            $user->givePermissionTo('forms.read.*');
        }

        $registrations = [];
        foreach ([$this->centralTenant, $this->tenant] as $tenant) {
            $registration = Registration::factory()->for($this->memberForm)->create();
            FieldResponse::factory()->for($registration)->for($this->memberTenantField, 'formField')->create([
                'response' => ['value' => (string) $tenant->id],
            ]);
            $registrations[] = [$registration->id, $tenant->fullname];
        }

        $rows = new FormRegistrationsExport($this->memberForm, $user)->rows();

        expect(array_slice($rows, 1))->toBe($registrations);
    })->with(['global reader' => false, 'super administrator' => true]);

    test('a global reader without update permission cannot download an export', function (): void {
        $user = makeUser($this->centralTenant);
        $user->givePermissionTo('forms.read.*');

        asUser($user)
            ->get(route('forms.export', $this->memberForm))
            ->assertForbidden();
    });
});

describe('catalog registration sections', function (): void {
    test('carries only the forms the user may open', function (): void {
        $user = makeRegistrationRecipient($this->tenant);

        asUserWithInertia($user)
            ->get(route('forms.show', $this->memberForm))
            ->assertInertia(fn (Assert $page) => $page
                ->where('adminNavigation.workspaces', function ($workspaces): bool {
                    $organization = collect($workspaces)->firstWhere('key', 'organizacija');
                    if (! $organization) {
                        return false;
                    }

                    $sectionKeys = collect($organization['sections'])->pluck('key');

                    return $sectionKeys->contains('registracija_nariai') && ! $sectionKeys->contains('registracija_atstovai');
                })
            );
    });

    test('carries both forms for a coordinator who also handles member registrations', function (): void {
        $user = makeRegistrationRecipient($this->tenant);
        ResponsibilityGrant::factory()->forDuty($user->duties()->first())->forTenant($this->tenant)->create();

        asUserWithInertia($user)
            ->get(route('forms.show', $this->memberForm))
            ->assertInertia(fn (Assert $page) => $page
                ->where('adminNavigation.workspaces', function ($workspaces): bool {
                    $organization = collect($workspaces)->firstWhere('key', 'organizacija');
                    if (! $organization) {
                        return false;
                    }

                    $sectionKeys = collect($organization['sections'])->pluck('key');

                    return $sectionKeys->contains('registracija_nariai') && $sectionKeys->contains('registracija_atstovai');
                })
            );
    });

    test('is empty for a user with no relevant role', function (): void {
        $user = makeUser($this->tenant);

        asUserWithInertia($user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('adminNavigation.workspaces', function ($workspaces): bool {
                    $organization = collect($workspaces)->firstWhere('key', 'organizacija');
                    if (! $organization) {
                        return true;
                    }

                    $sectionKeys = collect($organization['sections'])->pluck('key');

                    return ! $sectionKeys->contains('registracija_nariai') && ! $sectionKeys->contains('registracija_atstovai');
                })
            );
    });
});
