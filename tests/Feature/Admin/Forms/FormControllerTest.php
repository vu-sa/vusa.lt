<?php

use App\Enums\FormOptionSource;
use App\Exports\FormRegistrationsExport;
use App\Models\FieldResponse;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Institution;
use App\Models\Registration;
use App\Models\Tenant;
use App\Services\FormRegistrationVisibilityService;
use App\Services\Forms\FormPresenter;
use App\Settings\FormSettings;
use App\Support\LocalizedRouteSlugs;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
});

describe('unauthorized access', function (): void {
    test('cannot access index page', function (): void {
        asUser($this->user)
            ->get(route('forms.index'))
            ->assertStatus(403);
    });

    test('cannot view form', function (): void {
        $form = Form::factory()->for($this->tenant)->create();

        asUser($this->user)
            ->get(route('forms.show', $form))
            ->assertStatus(403);
    });

    test('cannot access create page', function (): void {
        asUser($this->user)
            ->get(route('forms.create'))
            ->assertStatus(403);
    });

    test('cannot store form', function (): void {
        $data = [
            'name' => ['lt' => 'Test forma', 'en' => 'Test Form'],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'path' => ['test-path'],
            'tenant_id' => $this->tenant->id,
        ];

        asUser($this->user)
            ->post(route('forms.store'), $data)
            ->assertStatus(403);
    });

    test('cannot access edit page', function (): void {
        $form = Form::factory()->for($this->tenant)->create();

        asUser($this->user)
            ->get(route('forms.edit', $form))
            ->assertStatus(403);
    });

    test('cannot update form', function (): void {
        $form = Form::factory()->for($this->tenant)->create();
        $data = [
            'name' => ['lt' => 'Updated forma', 'en' => 'Updated Form'],
            'description' => ['lt' => 'Updated aprašymas', 'en' => 'Updated description'],
            'path' => ['updated-path'],
            'tenant_id' => $this->tenant->id,
        ];

        asUser($this->user)
            ->put(route('forms.update', $form), $data)
            ->assertStatus(403);
    });

    test('cannot delete form', function (): void {
        $form = Form::factory()->for($this->tenant)->create();

        asUser($this->user)
            ->delete(route('forms.destroy', $form))
            ->assertStatus(403);
    });
});

describe('authorized access', function (): void {
    test('can access index page', function (): void {
        // Clear any existing forms to ensure clean test
        Form::query()->delete();

        $forms = Form::factory()->count(3)->for($this->tenant)->create();

        asUserWithInertia($this->admin)
            ->get(route('forms.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Forms/IndexForm')
                ->has('forms')
                ->has('forms.data', 3)
            );
    });

    test('index rows match the FormPresenter shape', function (): void {
        Form::factory()->for($this->tenant)->create(['name' => ['lt' => 'Anketa'], 'path' => ['lt' => 'anketa'], 'publish_time' => null]);

        asUserWithInertia($this->admin)
            ->get(route('forms.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('forms.data.0.name', ['lt' => 'Anketa', 'en' => ''])
                ->where('forms.data.0.path', ['lt' => 'anketa', 'en' => ''])
                ->where('forms.data.0.public_url', LocalizedRouteSlugs::route('registrationPage', ['registrationForm' => 'anketa'], 'lt'))
                ->where('forms.data.0.force_delete_blocked_reason', null)
                ->where('forms.data.0.tenant.id', $this->tenant->id)
                ->whereType('forms.data.0.registrations_count', 'integer')
                ->where('forms.data.0.close_time', null)
                ->where('forms.data.0.is_anonymous', false)
                ->where('forms.data.0.usages', [])
                ->whereType('forms.data.0.created_at', 'string')
                ->whereType('forms.data.0.can.update', 'boolean')
            );
    });

    test('index rows link only to public pages that open', function (): void {
        app()->setLocale('en');
        $open = Form::factory()->for($this->tenant)->create(['path' => ['lt' => 'anketa'], 'publish_time' => null]);
        $scheduled = Form::factory()->for($this->tenant)->create(['path' => ['lt' => 'busima'], 'publish_time' => now()->addDay()]);

        $urls = collect(FormPresenter::tableRows(Form::query()->whereKey([$open->id, $scheduled->id])->withCount('registrations')->with('tenant')->get(), $this->admin, app(FormRegistrationVisibilityService::class)))->pluck('public_url', 'id');

        expect($urls[$open->id])->toBe(LocalizedRouteSlugs::route('registrationPage', ['registrationForm' => 'anketa'], 'lt'))
            ->and($urls[$scheduled->id])->toBeNull();
    });

    test('index shows forms from all tenants for super admin', function (): void {
        // Clear any existing forms to ensure clean test
        Form::query()->delete();

        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->first();
        Form::factory()->for($this->tenant)->create([
            'name' => ['lt' => 'My Form', 'en' => 'My Form'],
            'publish_time' => now()->addDay(),
            'updated_at' => now(),
        ]);
        // The index sorts by updated_at desc; same-second timestamps would leave the order to chance.
        Form::factory()->for($otherTenant)->create([
            'name' => ['lt' => 'Other Form', 'en' => 'Other Form'],
            'publish_time' => now(),
            'updated_at' => now()->subMinute(),
        ]);

        // Use Super Admin user for cross-tenant access
        $superAdmin = makeAdminUser();

        asUserWithInertia($superAdmin)
            ->get(route('forms.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('forms.data', 2) // Super Admin sees all forms
                ->where('forms.data.0.name.lt', 'My Form')
                ->where('forms.data.1.name.lt', 'Other Form')
            );
    });

    test('index supports search filtering', function (): void {
        // Clear any existing forms to ensure clean test
        Form::query()->delete();

        Form::factory()->for($this->tenant)->create(['name' => ['lt' => 'Important Form', 'en' => 'Important Form']]);
        Form::factory()->for($this->tenant)->create(['name' => ['lt' => 'Regular Form', 'en' => 'Regular Form']]);

        asUserWithInertia($this->admin)
            ->get(route('forms.index', ['search' => 'Important']))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('forms.data', 1)
                ->where('forms.data.0.name.lt', 'Important Form')
            );
    });

    test('can view form', function (): void {
        $form = Form::factory()->for($this->tenant)->create();

        asUserWithInertia($this->admin)
            ->get(route('forms.show', $form))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Forms/ShowForm')
                ->has('form')
                ->where('form.id', $form->id)
            );
    });

    test('the record exposes the delete policy decision', function (bool $mayDelete): void {
        $form = Form::factory()->for($this->tenant)->create();
        $this->user->givePermissionTo('forms.read.padalinys');
        if ($mayDelete) {
            $this->user->givePermissionTo('forms.delete.padalinys');
        }

        asUserWithInertia($this->user)->get(route('forms.show', $form))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('can.delete', $mayDelete));
    })->with([true, false]);

    test('can view form from different tenant as super admin', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->first();
        $form = Form::factory()->for($otherTenant)->create();

        $superAdmin = makeAdminUser();

        asUser($superAdmin)
            ->get(route('forms.show', $form))
            ->assertStatus(200); // Super Admin can access any tenant's forms
    });

    test('can access create page', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('forms.create'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Forms/CreateForm')
            );
    });

    test('can access edit page', function (): void {
        $form = Form::factory()->for($this->tenant)->create();

        asUserWithInertia($this->admin)
            ->get(route('forms.edit', $form))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Forms/EditForm')
                ->has('form')
                ->where('form.id', $form->id)
            );
    });

    test('can edit form from different tenant as super admin', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->first();
        $form = Form::factory()->for($otherTenant)->create();

        $superAdmin = makeAdminUser();

        asUser($superAdmin)
            ->get(route('forms.edit', $form))
            ->assertStatus(200); // Super Admin can access any tenant's forms
    });

    test('can delete form', function (): void {
        $form = Form::factory()->for($this->tenant)->create();

        asUser($this->admin)
            ->delete(route('forms.destroy', $form))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSoftDeleted('forms', [
            'id' => $form->id,
        ]);
    });
});

describe('form creation with fields', function (): void {
    test('can create form with form fields', function (): void {
        $formData = [
            'name' => ['lt' => 'Registracijos forma', 'en' => 'Registration Form'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'path' => ['lt' => 'registracija', 'en' => 'registration'],
            'tenant_id' => $this->tenant->id,
            'redirect_to' => route('forms.index'),
            'publish_time' => now()->addHour()->toISOString(),
            'form_fields' => [
                [
                    'type' => 'text',
                    'label' => ['lt' => 'Pilnas vardas', 'en' => 'Full Name'],
                    'is_required' => true,
                    'order' => 1,
                ],
                [
                    'type' => 'email',
                    'label' => ['lt' => 'El. paštas', 'en' => 'Email'],
                    'is_required' => true,
                    'order' => 2,
                ],
                [
                    'type' => 'select',
                    'label' => ['lt' => 'Padalinys', 'en' => 'Department'],
                    'options' => ['option1', 'option2', 'option3'],
                    'is_required' => false,
                    'order' => 3,
                ],
            ],
        ];

        $response = asUser($this->admin)
            ->post(route('forms.store'), $formData)
            ->assertRedirect()
            ->assertSessionHas('success');

        $form = Form::with('formFields')->where('tenant_id', $this->tenant->id)->latest()->first();

        expect($form)->not()->toBeNull()
            ->and($form->tenant_id)->toBe($this->tenant->id)
            ->and($form->formFields)->toHaveCount(3);

        $textField = $form->formFields->where('type', 'text')->first();
        expect($textField->is_required)->toBeTrue()
            ->and($textField->getTranslation('label', 'lt'))->toBe('Pilnas vardas');

        $response->assertRedirectToRoute('forms.show', $form)->assertSessionHas('success');
        asUser($this->admin)->get(route('forms.show', $form))->assertOk();
    });

    test('can export form responses', function (): void {
        $form = Form::factory()->for($this->tenant)->create();

        // Create form field and responses for testing
        $field = FormField::factory()->create([
            'form_id' => $form->id,
            'label' => ['lt' => 'Vardas', 'en' => 'Name'],
        ]);

        $registration = Registration::factory()->create([
            'form_id' => $form->id,
        ]);

        FieldResponse::factory()->create([
            'registration_id' => $registration->id,
            'form_field_id' => $field->id,
            'response' => 'Test Response',
        ]);

        asUser($this->admin)
            ->get(route('forms.export', $form))
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    });

    test('shows the resolved source for both editor fields and legacy fields', function (): void {
        $form = Form::factory()->for($this->tenant)->create();
        FormField::factory()->for($form)->create([
            'type' => 'enum', 'order' => 1, 'use_model_options' => true, 'option_source' => 'institution',
            'options_model' => Tenant::class,
        ]);
        FormField::factory()->for($form)->create([
            'type' => 'enum', 'order' => 2, 'use_model_options' => true, 'options_model' => Tenant::class,
        ]);

        asUserWithInertia($this->admin)->get(route('forms.show', $form))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('form.form_fields.0.option_source', 'institution')
            ->where('form.form_fields.1.option_source', 'tenant'));
    });

    test('exports tenant full names and institution names instead of raw identifiers', function (): void {
        $form = Form::factory()->for($this->tenant)->create();
        $institution = Institution::factory()->for($this->tenant)->create([
            'name' => ['lt' => 'VU Senatas', 'en' => 'VU Senate'],
        ]);

        $tenantField = FormField::factory()->create([
            'form_id' => $form->id,
            'label' => ['lt' => 'Padalinys', 'en' => 'Unit'],
            'type' => 'enum',
            'use_model_options' => true,
            'option_source' => 'tenant',
            'options_model' => null,
            'order' => 1,
        ]);

        $legacyTenantField = FormField::factory()->create([
            'form_id' => $form->id,
            'label' => ['lt' => 'Senas padalinys', 'en' => 'Legacy unit'],
            'type' => 'enum',
            'use_model_options' => true,
            'option_source' => null,
            'options_model' => Tenant::class,
            'order' => 2,
        ]);

        $institutionField = FormField::factory()->create([
            'form_id' => $form->id,
            'label' => ['lt' => 'Institucija', 'en' => 'Institution'],
            'type' => 'enum',
            'use_model_options' => true,
            'option_source' => 'institution',
            'options_model' => null,
            'order' => 3,
        ]);

        $matched = Registration::factory()->for($form)->create();
        FieldResponse::factory()->for($matched)->for($tenantField, 'formField')->create([
            'response' => ['value' => $this->tenant->id],
        ]);
        FieldResponse::factory()->for($matched)->for($legacyTenantField, 'formField')->create([
            'response' => ['value' => (string) $this->tenant->id],
        ]);
        FieldResponse::factory()->for($matched)->for($institutionField, 'formField')->create([
            'response' => ['value' => $institution->id],
        ]);

        $unmatched = Registration::factory()->for($form)->create();
        FieldResponse::factory()->for($unmatched)->for($tenantField, 'formField')->create([
            'response' => ['value' => '999999'],
        ]);
        FieldResponse::factory()->for($unmatched)->for($legacyTenantField, 'formField')->create([
            'response' => ['value' => null],
        ]);
        FieldResponse::factory()->for($unmatched)->for($institutionField, 'formField')->create([
            'response' => ['value' => 'nonexistent-ulid'],
        ]);

        $rows = new FormRegistrationsExport($form, $this->admin)->rows();

        expect($rows)->toBe([
            ['Registracijos ID', 'Padalinys', 'Senas padalinys', 'Institucija'],
            [$matched->id, $this->tenant->fullname, $this->tenant->fullname, 'VU Senatas'],
            [$unmatched->id, '999999', null, 'nonexistent-ulid'],
        ]);
    });
});

describe('index sorting and scoping', function (): void {
    test('defaults to most recently updated first', function (): void {
        Form::query()->delete();

        $stale = Form::factory()->for($this->tenant)->create(['name' => ['lt' => 'Stale', 'en' => 'Stale']]);
        $fresh = Form::factory()->for($this->tenant)->create(['name' => ['lt' => 'Fresh', 'en' => 'Fresh']]);

        $stale->forceFill(['updated_at' => now()->subWeek()])->saveQuietly();
        $fresh->forceFill(['updated_at' => now()])->saveQuietly();

        asUserWithInertia($this->admin)
            ->get(route('forms.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('forms.data.0.name.lt', 'Fresh')
                ->where('forms.data.1.name.lt', 'Stale')
                ->where('sorting.0.id', 'updated_at')
                ->where('sorting.0.desc', true)
            );
    });

    test('does not list forms belonging to other tenants', function (): void {
        Form::query()->delete();

        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->first();

        Form::factory()->for($this->tenant)->create(['name' => ['lt' => 'Mine', 'en' => 'Mine']]);
        Form::factory()->for($otherTenant)->create(['name' => ['lt' => 'Theirs', 'en' => 'Theirs']]);

        asUserWithInertia($this->admin)
            ->get(route('forms.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('forms.data', 1)
                ->where('forms.data.0.name.lt', 'Mine')
            );
    });

    test('exposes the registration count and no longer passes the shortcut card props', function (): void {
        Form::query()->delete();

        $form = Form::factory()->for($this->tenant)->create();
        $field = FormField::factory()->for($form)->create();

        $registration = Registration::factory()->for($form)->create();
        FieldResponse::factory()->for($registration)->for($field, 'formField')->create();

        asUserWithInertia($this->admin)
            ->get(route('forms.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('forms.data.0.registrations_count', 1)
                ->missing('memberFormId')
                ->missing('canAccessMemberForm')
                ->missing('studentRepFormId')
                ->missing('canAccessStudentRepForm')
            );
    });
});

describe('updating form fields', function (): void {
    test('rejecting a field from another form leaves both forms and saved responses intact', function (): void {
        $form = Form::factory()->for($this->tenant)->create()->refresh();
        $otherForm = Form::factory()->for($this->tenant)->create()->refresh();
        $retainedField = FormField::factory()->for($form)->create()->refresh();
        $omittedField = FormField::factory()->for($form)->create()->refresh();
        $registration = Registration::factory()->for($form)->create();
        $answer = FieldResponse::factory()->for($registration)->for($omittedField, 'formField')->create()->refresh();
        $foreignField = FormField::factory()->for($otherForm)->create([
            'label' => ['lt' => 'Svetimas', 'en' => 'Foreign'],
        ])->refresh();

        asUser($this->admin)
            ->put(route('forms.update', $form), [
                'name' => ['lt' => 'Forma', 'en' => 'Form'],
                'description' => ['lt' => '', 'en' => ''],
                'path' => ['lt' => 'forma', 'en' => 'form'],
                'tenant_id' => $this->tenant->id,
                'form_fields' => [
                    [
                        'id' => $retainedField->id,
                        'type' => 'string',
                        'label' => ['lt' => 'Pakeista', 'en' => 'Changed'],
                    ],
                    [
                        'id' => 'new-field',
                        'type' => 'string',
                        'label' => ['lt' => 'Naujas', 'en' => 'New'],
                    ],
                    [
                        'id' => $foreignField->id,
                        'type' => 'string',
                        'label' => ['lt' => 'Pavogta', 'en' => 'Hijacked'],
                        'is_required' => false,
                        'order' => 1,
                        'options' => null,
                    ],
                ],
            ])
            ->assertForbidden();

        expect($form->fresh()->getAttributes())->toEqual($form->getAttributes())
            ->and($form->formFields()->orderBy('id')->pluck('id')->all())->toBe([$retainedField->id, $omittedField->id])
            ->and($retainedField->fresh()->getAttributes())->toEqual($retainedField->getAttributes())
            ->and($omittedField->fresh()->getAttributes())->toEqual($omittedField->getAttributes())
            ->and($answer->fresh()?->getAttributes())->toEqual($answer->getAttributes())
            ->and($otherForm->fresh()->getAttributes())->toEqual($otherForm->getAttributes())
            ->and($foreignField->fresh()->getAttributes())->toEqual($foreignField->getAttributes());
    });

    test('keeps the field description when the form already has registrations', function (): void {
        $form = Form::factory()->for($this->tenant)->create();
        $field = FormField::factory()->for($form)->create([
            'type' => 'string',
            'label' => ['lt' => 'Vardas', 'en' => 'Name'],
            'description' => ['lt' => 'Įrašyk vardą', 'en' => 'Enter your name'],
            'is_required' => true,
        ]);

        $registration = Registration::factory()->for($form)->create();
        FieldResponse::factory()->for($registration)->for($field, 'formField')->create();

        asUser($this->admin)
            ->put(route('forms.update', $form), [
                'name' => ['lt' => 'Forma', 'en' => 'Form'],
                'description' => ['lt' => '', 'en' => ''],
                'path' => ['lt' => 'forma', 'en' => 'form'],
                'tenant_id' => $this->tenant->id,
                'form_fields' => [
                    [
                        'id' => $field->id,
                        'type' => 'string',
                        'label' => ['lt' => 'Vardas', 'en' => 'Name'],
                        'description' => ['lt' => 'Įrašyk vardą', 'en' => 'Enter your name'],
                        'is_required' => false,
                        'order' => 1,
                        'options' => null,
                    ],
                ],
            ])
            ->assertRedirect();

        expect($field->fresh()->getTranslation('description', 'lt'))->toBe('Įrašyk vardą');
    });

    test('rolls back the form save and field deletion when a field write fails', function (): void {
        $form = Form::factory()->for($this->tenant)->create()->refresh();
        $omittedField = FormField::factory()->for($form)->create();

        FormField::creating(fn () => throw new RuntimeException('Field write failed.'));
        $this->withoutExceptionHandling();

        expect(fn () => asUser($this->admin)->put(route('forms.update', $form), [
            'name' => ['lt' => 'Pakeista forma', 'en' => 'Changed form'],
            'path' => $form->getTranslations('path'),
            'tenant_id' => $this->tenant->id,
            'form_fields' => [
                ['id' => 'new-field', 'type' => 'string', 'label' => ['lt' => 'Naujas', 'en' => 'New']],
            ],
        ]))->toThrow(RuntimeException::class, 'Field write failed.')
            ->and($form->fresh()->getAttributes())->toEqual($form->getAttributes())
            ->and($form->formFields()->pluck('id')->all())->toBe([$omittedField->id]);
    });

    test('keeps answered fields and choice values intact', function (string $change, string $error): void {
        $form = Form::factory()->for($this->tenant)->create();
        $field = FormField::factory()->for($form)->create([
            'type' => 'enum', 'is_required' => false, 'use_model_options' => false,
            'options' => [['value' => 'original', 'label' => ['lt' => 'Pirmas', 'en' => 'First']]],
        ]);
        $answer = FieldResponse::factory()->for(Registration::factory()->for($form))
            ->for($field, 'formField')->create(['response' => ['value' => 'original']]);

        $payload = [
            'name' => $form->getTranslations('name'),
            'path' => $form->getTranslations('path'),
            'tenant_id' => $this->tenant->id,
            'form_fields' => [$field->toFullArray()],
        ];
        match ($change) {
            'omit' => $payload = collect($payload)->except('form_fields')->all(),
            'remove' => $payload['form_fields'] = [],
            'add' => $payload['form_fields'][] = ['id' => 'new-extra', 'type' => 'string', 'label' => ['lt' => 'Naujas', 'en' => 'New']],
            'type' => $payload['form_fields'][0]['type'] = 'number',
            'subtype' => $payload['form_fields'][0]['subtype'] = 'email',
            'model options' => $payload['form_fields'][0]['use_model_options'] = true,
            'required' => $payload['form_fields'][0]['is_required'] = true,
            'remove choice' => $payload['form_fields'][0]['options'] = [],
            'edit value' => $payload['form_fields'][0]['options'][0]['value'] = 'different',
        };

        asUser($this->admin)->putJson(route('forms.update', $form), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors($error);

        expect($form->formFields()->pluck('id')->all())->toBe([$field->id])
            ->and($answer->fresh()?->response)->toBe(['value' => 'original'])
            ->and($field->fresh()->options)->toBe($field->options);
    })->with([
        'omitted fields' => ['omit', 'form_fields'],
        'removed field' => ['remove', 'form_fields'],
        'added field' => ['add', 'form_fields'],
        'type' => ['type', 'form_fields.0.type'],
        'subtype' => ['subtype', 'form_fields.0.subtype'],
        'model options' => ['model options', 'form_fields.0.use_model_options'],
        'required' => ['required', 'form_fields.0.is_required'],
        'removed choice' => ['remove choice', 'form_fields.0.options'],
        'changed choice value' => ['edit value', 'form_fields.0.options'],
    ]);

    test('normalizes answered choice values and still requires a match for each saved choice', function (bool $collapse): void {
        $form = Form::factory()->for($this->tenant)->create();
        $field = FormField::factory()->for($form)->create([
            'type' => 'enum',
            'subtype' => '',
            'options' => [
                ['value' => 1, 'label' => ['lt' => 'Pirmas', 'en' => 'First']],
                ['value' => '1', 'label' => ['lt' => 'Antras', 'en' => 'Second']],
                ['value' => '', 'label' => ['lt' => 'Tuščias', 'en' => 'Empty']],
            ],
        ]);
        $answer = FieldResponse::factory()->for(Registration::factory()->for($form))
            ->for($field, 'formField')->create(['response' => ['value' => 1]]);
        $choices = $field->options;
        $choices[0]['value'] = '1';
        if ($collapse) {
            array_shift($choices);
        }

        $response = asUser($this->admin)->putJson(route('forms.update', $form), [
            'name' => $form->getTranslations('name'),
            'path' => $form->getTranslations('path'),
            'tenant_id' => $this->tenant->id,
            'form_fields' => [array_replace($field->toFullArray(), ['options' => $choices])],
        ]);

        if ($collapse) {
            $response->assertUnprocessable()->assertJsonValidationErrors('form_fields.0.options');
            expect($field->fresh()->options)->toBe($field->options);
        } else {
            $response->assertRedirect()->assertSessionHasNoErrors();
            expect($field->refresh()->subtype)->toBeNull()
                ->and(array_column($field->options, 'value'))->toBe(['1', '1', null]);
        }
        expect($answer->fresh()->response)->toBe(['value' => 1]);
    })->with(['round trip' => false, 'duplicate removed' => true]);

    test('an answered legacy field can save its equivalent typed option source', function (string $source, bool $allowed): void {
        $form = Form::factory()->for($this->tenant)->create();
        $field = FormField::factory()->for($form)->create([
            'type' => 'enum', 'use_model_options' => true, 'option_source' => null, 'options_model' => Tenant::class,
        ]);
        FieldResponse::factory()->for(Registration::factory()->for($form))->for($field, 'formField')
            ->create(['response' => ['value' => $this->tenant->id]]);

        $response = asUser($this->admin)->putJson(route('forms.update', $form), [
            'name' => $form->getTranslations('name'),
            'path' => $form->getTranslations('path'),
            'tenant_id' => $this->tenant->id,
            'form_fields' => [array_replace($field->toFullArray(), ['option_source' => $source])],
        ]);

        if ($allowed) {
            $response->assertRedirect()->assertSessionHasNoErrors();
        } else {
            $response->assertUnprocessable()->assertJsonValidationErrors('form_fields.0.option_source');
        }
        expect($field->fresh()->option_source?->value)->toBe($allowed ? 'tenant' : null);
    })->with(['same source' => ['tenant', true], 'different source' => ['institution', false]]);

    test('accepts new choices, revised copy and a required field becoming optional after a registration', function (): void {
        $form = Form::factory()->for($this->tenant)->create();
        $field = FormField::factory()->for($form)->create([
            'type' => 'enum', 'is_required' => true,
            'options' => [['value' => 'original', 'label' => ['lt' => 'Pirmas', 'en' => 'First']]],
        ]);
        $answer = FieldResponse::factory()->for(Registration::factory()->for($form))
            ->for($field, 'formField')->create(['response' => ['value' => 'original']]);
        $choices = [
            ['value' => 'new', 'label' => ['lt' => 'Naujas', 'en' => 'New']],
            ['value' => 'original', 'label' => ['lt' => 'Pervadintas', 'en' => 'Renamed']],
        ];

        asUser($this->admin)->put(route('forms.update', $form), [
            'name' => $form->getTranslations('name'),
            'path' => $form->getTranslations('path'),
            'tenant_id' => $this->tenant->id,
            'form_fields' => [array_replace($field->toFullArray(), [
                'options' => $choices,
                'is_required' => false,
                'label' => ['lt' => 'Naujas klausimas', 'en' => 'New question'],
                'placeholder' => ['lt' => 'Pasirink', 'en' => 'Choose'],
                'order' => 101,
            ])],
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect($field->refresh()->options)->toBe($choices)
            ->and($field->is_required)->toBeFalse()
            ->and($field->getTranslation('label', 'en'))->toBe('New question')
            ->and($field->getTranslation('placeholder', 'en'))->toBe('Choose')
            ->and($field->order)->toBe(101)
            ->and($answer->fresh()->response)->toBe(['value' => 'original']);
    });

    test('reports an invalid form field ID as a validation error', function (): void {
        $form = Form::factory()->for($this->tenant)->create();

        asUser($this->admin)->putJson(route('forms.update', $form), [
            'name' => $form->getTranslations('name'),
            'path' => $form->getTranslations('path'),
            'tenant_id' => $this->tenant->id,
            'form_fields' => [
                ['id' => ['invalid'], 'type' => 'string', 'label' => ['lt' => 'Laukas', 'en' => 'Field']],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('form_fields.0.id');
    });

    test('saves form attributes and creates, updates and removes fields in one edit', function (): void {
        $form = Form::factory()->for($this->tenant)->create();
        $retainedField = FormField::factory()->for($form)->create();
        $omittedField = FormField::factory()->for($form)->create();

        asUser($this->admin)
            ->put(route('forms.update', $form), [
                'name' => ['lt' => 'Forma', 'en' => 'Form'],
                'description' => ['lt' => '', 'en' => ''],
                'path' => ['lt' => 'forma', 'en' => 'form'],
                'tenant_id' => $this->tenant->id,
                'form_fields' => [
                    [
                        'id' => (string) $retainedField->id,
                        'type' => 'string',
                        'label' => ['lt' => 'Pakeista', 'en' => 'Changed'],
                        'order' => 2,
                    ],
                    [
                        'id' => 'new-6a4e2c1f-0b8d-4c2e-9f11-3a5b7c9d1e2f',
                        'type' => 'string',
                        'label' => ['lt' => 'Naujas', 'en' => 'New'],
                        'is_required' => false,
                        'order' => 1,
                        'options' => null,
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        expect($form->fresh()->getTranslations('name'))->toBe(['lt' => 'Forma', 'en' => 'Form'])
            ->and($retainedField->fresh()->getTranslation('label', 'lt'))->toBe('Pakeista')
            ->and($omittedField->fresh())->toBeNull()
            ->and($form->formFields()->whereKeyNot($retainedField->id)->sole()->getTranslation('label', 'lt'))->toBe('Naujas');
    });
});

describe('validation', function (): void {
    test('store requires valid data', function (): void {
        $data = [
            'name' => ['lt' => ''], // Missing required field
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            // Missing required 'path' and 'tenant_id' fields
        ];

        asUser($this->admin)
            ->post(route('forms.store'), $data)
            ->assertStatus(302)
            ->assertSessionHasErrors(['path', 'tenant_id']);
    });

    test('update requires valid data', function (): void {
        $form = Form::factory()->for($this->tenant)->create();
        $data = [
            'name' => ['lt' => ''], // Missing required field
            // Missing required 'path' and 'tenant_id' fields
        ];

        asUser($this->admin)
            ->put(route('forms.update', $form), $data)
            ->assertStatus(302)
            ->assertSessionHasErrors(['path', 'tenant_id']);
    });
});

test('anonymity cannot change once the form has an answer', function (bool $anonymous): void {
    $form = Form::factory()->for($this->tenant)->create(['is_anonymous' => $anonymous]);
    $answer = Registration::factory()->for($form)->create();

    asUser($this->admin)->putJson(route('forms.update', $form), [
        'tenant_id' => $this->tenant->id,
        'name' => $form->getTranslations('name'),
        'path' => [],
        'form_fields' => [],
        'is_anonymous' => ! $anonymous,
    ])->assertUnprocessable()->assertJsonValidationErrors('is_anonymous');

    $this->assertModelExists($answer);
    expect($form->fresh()->is_anonymous)->toBe($anonymous);
})->with([true, false]);

test('an editor can delete one answer and its field responses', function (): void {
    $form = Form::factory()->for($this->tenant)->create();
    $field = FormField::factory()->for($form)->create();
    $answer = Registration::factory()->for($form)->create();
    $response = FieldResponse::factory()->for($answer)->for($field, 'formField')->create();
    $other = Registration::factory()->for($form)->create();
    $editor = makeTenantUserWithPermissions(['forms.update.padalinys'], $this->tenant);

    asUser($editor)->delete(route('forms.registrations.destroy', [$form, $answer]))
        ->assertRedirect()->assertSessionHas('success', __('forms.messages.submission_deleted'));

    $this->assertModelMissing($answer);
    $this->assertModelMissing($response);
    $this->assertModelExists($other);
});

test('a form reader cannot delete an answer', function (): void {
    $form = Form::factory()->for($this->tenant)->create();
    $answer = Registration::factory()->for($form)->create();
    $reader = makeTenantUserWithPermissions(['forms.read.padalinys'], $this->tenant);

    asUser($reader)->delete(route('forms.registrations.destroy', [$form, $answer]))->assertForbidden();

    $this->assertModelExists($answer);
});

test('deleting an answer through a different form returns 404', function (): void {
    $form = Form::factory()->for($this->tenant)->create();
    $otherForm = Form::factory()->for($this->tenant)->create();
    $answer = Registration::factory()->for($otherForm)->create();

    asUser($this->admin)->delete(route('forms.registrations.destroy', [$form, $answer]))->assertNotFound();

    $this->assertModelExists($answer);
});

test('an editor cannot delete a shared registration outside their answer visibility', function (): void {
    $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
    $form = Form::factory()->for($this->tenant)->create();
    $field = FormField::factory()->for($form)->create([
        'type' => 'enum',
        'use_model_options' => true,
        'option_source' => FormOptionSource::Tenant,
    ]);
    $answer = Registration::factory()->for($form)->create();
    FieldResponse::factory()->for($answer)->for($field, 'formField')->create([
        'response' => ['value' => $otherTenant->id],
    ]);
    $settings = app(FormSettings::class);
    $settings->member_registration_form_id = $form->id;
    $settings->save();
    $editor = makeTenantUserWithPermissions(['forms.read.padalinys', 'forms.update.padalinys'], $this->tenant);

    asUser($editor)->delete(route('forms.registrations.destroy', [$form, $answer]))->assertNotFound();

    $this->assertModelExists($answer);
});

describe('registrations on the form page', function (): void {
    beforeEach(function (): void {
        $this->form = Form::factory()->for($this->tenant)->create();
        $this->nameField = FormField::factory()->for($this->form)->create(['type' => 'string', 'order' => 1, 'options' => null]);
        $this->yearField = FormField::factory()->for($this->form)->create([
            'type' => 'enum', 'order' => 2,
            'options' => ['Pirmas', ['value' => '2', 'label' => ['lt' => 'Antras', 'en' => 'Second']]],
        ]);
        $this->register = function (string $name, string $year): Registration {
            $registration = Registration::factory()->for($this->form)->create();
            foreach ([[$this->nameField, $name], [$this->yearField, $year]] as [$field, $value]) {
                $registration->fieldResponses()->make(['response' => ['value' => $value]])->formField()->associate($field)->save();
            }

            return $registration;
        };
        $this->panel = function (array $query, Closure $assert): void {
            asUserWithInertia($this->admin)->get(route('forms.show', ['form' => $this->form, ...$query]))->assertOk()
                ->assertInertia(fn (Assert $page) => $page->loadDeferredProps($assert));
        };
    });

    test('are sent one page at a time with the full count', function (): void {
        $registrations = collect(range(1, 17))->map(fn (int $number): Registration => ($this->register)("Narys {$number}", '2'));

        ($this->panel)(['page' => 2, 'sort' => 'id:asc'], fn (Assert $page) => $page
            ->has('registrationPanel.rows', 2)
            ->where('registrationPanel.rows.0.id', $registrations[15]->id)
            ->where("registrationPanel.rows.0.answers.{$this->nameField->id}", 'Narys 16')
            ->where('registrationPanel.total', 17)
            ->where('registrationPanel.matching', 17));

        ($this->panel)(['page' => 99], fn (Assert $page) => $page->where('registrationPanel.page', 2)->has('registrationPanel.rows', 2));
    });

    test('are searched, filtered and sorted by their answers', function (): void {
        $zita = ($this->register)('Zita_100%', '2');
        $ana = ($this->register)('ana', 'Pirmas');
        $berta = ($this->register)('Berta', '2');
        $ids = fn (array $query, array $expected) => ($this->panel)($query, fn (Assert $page) => $page
            ->where('registrationPanel.rows', fn ($rows): bool => collect($rows)->pluck('id')->all() === $expected)
            ->where('registrationPanel.total', 3));

        $ids(['search' => 'BERT'], [$berta->id]);
        $ids(['search' => 'a_1'], [$zita->id]);
        $ids(['search' => 'a|'], []);
        $ids(['filters' => json_encode([$this->yearField->id => ['2']]), 'sort' => 'id:asc'], [$zita->id, $berta->id]);
        $ids(['sort' => "{$this->nameField->id}:asc"], [$ana->id, $berta->id, $zita->id]);
        $ids(['sort' => "{$this->nameField->id}:desc"], [$zita->id, $berta->id, $ana->id]);
        $ids(['sort' => 'password:asc', 'filters' => '{"nope":["x"]}'], [$zita->id, $ana->id, $berta->id]);
    });

    test('list every choice with a label, however the form stored it', function (): void {
        asUserWithInertia($this->admin)->get(route('forms.show', $this->form))
            ->assertInertia(fn (Assert $page) => $page->where('form.form_fields.1.options', [
                ['value' => 'Pirmas', 'label' => 'Pirmas'],
                ['value' => '2', 'label' => 'Antras'],
            ]));
    });
});
