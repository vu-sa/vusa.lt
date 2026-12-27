<?php

use App\Models\Form;
use App\Models\FormField;
use App\Models\Tenant;
use App\Support\LocalizedRouteSlugs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

test('the registration page only ships the public form definition and accepts a blank alternate path', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $form = Form::factory()->for($tenant)->published()->create([
        'name' => ['lt' => 'Anketa', 'en' => 'Survey'],
        'path' => ['lt' => 'anketa', 'en' => null],
    ]);
    $field = FormField::factory()->for($form)->create([
        'type' => 'enum',
        'label' => ['lt' => 'Spalva', 'en' => 'Colour'],
        'options' => [['value' => 'blue', 'label' => ['lt' => 'Mėlyna', 'en' => 'Blue']]],
    ]);

    $this->get(LocalizedRouteSlugs::route('registrationPage', ['registrationForm' => 'anketa'], 'lt'))
        ->assertOk()->assertInertia(fn (Assert $props) => $props
        ->where('otherLangURL', null)
        ->has('form', fn (Assert $formProp) => $formProp
            ->where('id', $form->id)
            ->where('name', 'Anketa')
            ->has('description')
            ->where('is_closed', false)
            ->where('closed_message', null)
            ->has('form_fields', 1)
            ->has('form_fields.0', fn (Assert $fieldProp) => $fieldProp
                ->where('id', $field->id)
                ->where('label', 'Spalva')
                ->hasAll('description', 'placeholder', 'default_value', 'subtype', 'is_required', 'option_source')
                ->where('type', 'enum')
                ->where('options', [['value' => 'blue', 'label' => ['lt' => 'Mėlyna', 'en' => 'Blue']]]))));

    $this->get(LocalizedRouteSlugs::route('registrationPage', ['registrationForm' => 'null'], 'en'))
        ->assertNotFound();
});
