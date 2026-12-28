<?php

use App\Enums\FormOptionSource;
use App\Events\MemberRegistrationCreated;
use App\Events\StudentRepRegistrationCreated;
use App\Models\Duty;
use App\Models\FieldResponse;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Registration;
use App\Models\Tenant;
use App\Models\User;
use App\Services\FormOptionResolver;
use App\Settings\FormSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->form = Form::factory()->published()->create(['tenant_id' => Tenant::query()->first()->id]);
    $this->field = FormField::factory()->for($this->form)->create([
        'type' => 'string',
        'is_required' => true,
        'label' => ['lt' => 'Atsakymas', 'en' => 'Answer'],
    ]);
});

test('registration values are validated by their field definition', function (string $type, mixed $value, bool $valid, ?string $subtype = null): void {
    $this->field->update(['type' => $type, 'subtype' => $subtype, 'options' => [['value' => 0, 'label' => ['lt' => 'Nulis', 'en' => 'Zero']]]]);
    $response = $this->postJson(route('registrations.store', $this->form), ['data' => [$this->field->id => ['value' => $value]]]);

    if ($valid) {
        $response->assertRedirect();
        expect(Registration::query()->count())->toBe(1)
            ->and(FieldResponse::query()->first()->response['value'])->toBe($value);
    } else {
        $response->assertUnprocessable()->assertJsonValidationErrors("data.{$this->field->id}.value");
        expect(Registration::query()->count())->toBe(0);
    }
})->with([
    'string' => ['string', 'Jonas', true],
    'string at the limit' => ['string', str_repeat('a', 5000), true],
    'string over the limit' => ['string', str_repeat('a', 5001), false],
    'text at the limit' => ['text', str_repeat('a', 5000), true],
    'text over the limit' => ['text', str_repeat('a', 5001), false],
    'legacy text' => ['text', 'Long answer', true],
    'required whitespace' => ['string', '  ', false],
    'text object' => ['string', ['nested'], false],
    'email subtype' => ['string', 'jonas@example.com', true, 'email'],
    'invalid email subtype' => ['string', 'invalid', false, 'email'],
    'name' => ['string', "Ona Marija O'Neil-Žukė", true, 'name'],
    'single-word name' => ['string', 'Jonas', true, 'name'],
    'name with an initial' => ['string', 'Jonas K. Petraitis', true, 'name'],
    'name pasted with a tab' => ['string', "Jonas\tPetraitis", true, 'name'],
    'name over the limit' => ['string', str_repeat('a', 256), false, 'name'],
    'name with a markdown link' => ['string', '[Patvirtink](https://example.com/x)', false, 'name'],
    'name with a bare link' => ['string', 'Jonas www.example.com', false, 'name'],
    'name with a line break' => ['string', "Jonas\nPetraitis", false, 'name'],
    'legacy email' => ['email', 'invalid', false],
    'number zero' => ['number', 0, true],
    'numeric string' => ['number', '0', true],
    'invalid number' => ['number', 'invalid', false],
    'consent' => ['boolean', true, true],
    'unchecked consent' => ['boolean', false, false],
    'invalid boolean' => ['boolean', 'not a boolean', false],
    'date' => ['date', '2026-10-27', true],
    'invalid date' => ['date', 'not a date', false],
    'invalid calendar date' => ['date', '2026-02-30', false],
    'zero option' => ['enum', 0, true],
    'legacy select' => ['select', '0', true],
    'invalid option' => ['enum', 'unknown', false],
    'option collection' => ['enum', [0], false],
]);

test('optional fields accept blank values and false', function (string $type, mixed $value): void {
    $this->field->update(['type' => $type, 'is_required' => false]);
    $this->postJson(route('registrations.store', $this->form), ['data' => [$this->field->id => ['value' => $value]]])->assertRedirect();
})->with([['boolean', false], ['number', null], ['string', null], ['date', null], ['enum', null]]);

test('malformed and foreign field responses are rejected without writes', function (string $shape): void {
    $data = match ($shape) {
        'scalar data' => 'invalid',
        'scalar response' => [$this->field->id => 'invalid'],
        'missing value' => [$this->field->id => []],
        'extra attributes' => [$this->field->id => ['value' => 'valid', 'unexpected' => true]],
        'foreign field' => [$this->field->id => ['value' => 'valid'], FormField::factory()->create()->id => ['value' => 'foreign']],
    };
    $this->postJson(route('registrations.store', $this->form), ['data' => $data])->assertUnprocessable();
    expect(Registration::query()->count())->toBe(0);
})->with(['scalar data', 'scalar response', 'missing value', 'extra attributes', 'foreign field']);

test('optional responses still require a value key when supplied', function (): void {
    $this->field->update(['is_required' => false]);
    $this->postJson(route('registrations.store', $this->form), ['data' => [$this->field->id => []]])
        ->assertUnprocessable()->assertJsonValidationErrors("data.{$this->field->id}.value");
});

test('precognition validates only the requested field and has no side effects', function (): void {
    Event::fake([MemberRegistrationCreated::class, StudentRepRegistrationCreated::class]);
    Mail::fake();
    Notification::fake();
    $other = FormField::factory()->for($this->form)->create(['type' => 'email', 'is_required' => true]);
    $this->withHeaders(['Precognition' => 'true', 'Precognition-Validate-Only' => "data.{$this->field->id}.value"])
        ->postJson(route('registrations.store', $this->form), ['data' => [$this->field->id => ['value' => 'valid']]])
        ->assertNoContent()->assertHeader('Precognition-Success', 'true');
    expect(Registration::query()->count())->toBe(0)->and(FieldResponse::query()->count())->toBe(0);
    Event::assertNotDispatched(MemberRegistrationCreated::class);
    Event::assertNotDispatched(StudentRepRegistrationCreated::class);
    Mail::assertNothingSent();
    Notification::assertNothingSent();

    $this->flushHeaders()->postJson(route('registrations.store', $this->form), ['data' => [$this->field->id => ['value' => 'valid']]])
        ->assertUnprocessable()->assertJsonValidationErrors("data.{$other->id}.value");
});

test('precognition returns localized field errors', function (string $locale, string $label): void {
    app()->setLocale($locale);
    $this->withHeaders(['Precognition' => 'true', 'Precognition-Validate-Only' => "data.{$this->field->id}.value"])
        ->postJson(route('registrations.store', $this->form), ['data' => [$this->field->id => ['value' => null]]])
        ->assertUnprocessable()->assertJsonValidationErrors("data.{$this->field->id}.value")
        ->assertSee($label);
})->with([['lt', 'Atsakymas'], ['en', 'Answer']]);

test('unpublished forms reject validation requests', function (): void {
    $this->form->update(['publish_time' => now()->addDay()]);
    $this->withHeaders(['Precognition' => 'true', 'Precognition-Validate-Only' => "data.{$this->field->id}.value"])
        ->postJson(route('registrations.store', $this->form), ['data' => [$this->field->id => ['value' => 'valid']]])->assertForbidden();
});

test('validation requests have a separate rate limit from submissions', function (): void {
    $payload = ['data' => [$this->field->id => ['value' => 'valid']]];
    for ($i = 0; $i < 60; $i++) {
        $this->withHeaders(['Precognition' => 'true', 'Precognition-Validate-Only' => "data.{$this->field->id}.value"])
            ->postJson(route('registrations.store', $this->form), $payload)->assertNoContent();
    }
    $this->postJson(route('registrations.store', $this->form), $payload)->assertTooManyRequests();
    $this->flushHeaders()->postJson(route('registrations.store', $this->form), $payload)->assertRedirect();
});

test('model-backed options are checked against their source', function (string $model, bool $valid): void {
    $this->field->update([
        'type' => 'enum', 'use_model_options' => true,
        'option_source' => $model === Tenant::class ? FormOptionSource::Tenant : FormOptionSource::Institution,
    ]);
    $value = $valid ? $model::factory()->create()->getKey() : 'missing-option';
    $response = $this->postJson(route('registrations.store', $this->form), ['data' => [$this->field->id => ['value' => $value]]]);
    if ($valid) {
        $response->assertRedirect();
    } else {
        $response->assertUnprocessable()->assertJsonValidationErrors("data.{$this->field->id}.value");
    }
})->with([
    'tenant accepted' => [Tenant::class, true],
    'tenant rejected' => [Tenant::class, false],
    'institution accepted' => [Institution::class, true],
    'institution rejected' => [Institution::class, false],
]);

test('student rep submissions honor institution types and allow a seat filled after the form was opened', function (): void {
    Event::fake([StudentRepRegistrationCreated::class]);
    $type = InstitutionType::factory()->create();
    $allowed = Institution::factory()->hasAttached($type, [], 'types')->create();
    $other = Institution::factory()->create();

    $settings = app(FormSettings::class);
    $settings->student_rep_registration_form_id = $this->form->id;
    $settings->student_rep_institution_type_ids = [$type->id];
    $settings->save();
    $this->field->update(['type' => 'enum', 'use_model_options' => true, 'option_source' => FormOptionSource::Institution]);
    $resolver = app(FormOptionResolver::class);
    expect($resolver->optionsFor($this->form, $this->field)->pluck('value')->all())->toBe([$allowed->id]);

    $duty = Duty::factory()->for($allowed)->create();
    $duty->users()->attach(User::factory()->create(), ['start_date' => today()->subDay()]);
    expect($resolver->optionsFor($this->form, $this->field))->toBeEmpty();

    $fieldId = $this->field->id;
    $this->postJson(route('registrations.store', $this->form), ['data' => [$fieldId => ['value' => $other->id]]])
        ->assertUnprocessable()->assertJsonValidationErrors("data.{$fieldId}.value");
    $this->postJson(route('registrations.store', $this->form), ['data' => [$fieldId => ['value' => $allowed->id]]])
        ->assertRedirect();

    expect($this->form->registrations()->count())->toBe(1);
    Event::assertDispatched(StudentRepRegistrationCreated::class, fn ($event) => $event->institution->is($allowed));
});

test('omitted optional responses do not create field responses', function (): void {
    $optional = FormField::factory()->for($this->form)->create(['type' => 'number', 'is_required' => false]);
    $this->postJson(route('registrations.store', $this->form), ['data' => [$this->field->id => ['value' => 'valid']]])->assertRedirect();
    expect(FieldResponse::query()->where('form_field_id', $optional->id)->exists())->toBeFalse();
});

test('cannot submit registration to unpublished form', function (): void {
    $form = Form::factory()->create([
        'tenant_id' => $this->form->tenant_id,
        'publish_time' => now()->addHour(), // Future publish time
    ]);

    $textField = FormField::factory()->create([
        'form_id' => $form->id,
        'type' => 'text',
        'is_required' => true,
    ]);

    $this->post(route('registrations.store', $form), [
        'data' => [
            $textField->id => ['value' => 'Test Value'],
        ],
    ])->assertForbidden();

    expect(Registration::query()->whereBelongsTo($form)->exists())->toBeFalse();
});

test('accepts valid data for all field types', function (): void {
    $textField = $this->field;

    $emailField = FormField::factory()->create([
        'form_id' => $this->form->id,
        'type' => 'email',
    ]);

    $numberField = FormField::factory()->create([
        'form_id' => $this->form->id,
        'type' => 'number',
    ]);

    $selectField = FormField::factory()->create([
        'form_id' => $this->form->id,
        'type' => 'select',
        'options' => [['value' => 'option1', 'label' => ['lt' => 'Pirmas', 'en' => 'First']]],
    ]);

    $user = makeUser($this->form->tenant);
    $response = asUser($user)->post(route('registrations.store', $this->form), [
        'data' => [
            $textField->id => ['value' => 'Valid text'],
            $emailField->id => ['value' => 'valid@example.com'],
            $numberField->id => ['value' => '123'],
            $selectField->id => ['value' => 'option1'],
        ],
    ]);

    $response->assertRedirect()->assertSessionHasNoErrors();

    $registration = Registration::query()->whereBelongsTo($this->form)->sole();
    expect($registration->user_id)->toBe($user->id)
        ->and(FieldResponse::query()->whereBelongsTo($registration)->get()->mapWithKeys(
            fn (FieldResponse $field) => [$field->form_field_id => $field->response['value']]
        )->all())->toMatchArray([
            $textField->id => 'Valid text',
            $emailField->id => 'valid@example.com',
            $numberField->id => '123',
            $selectField->id => 'option1',
        ]);
});

test('refuses submissions at the closing time', function (): void {
    $this->freezeSecond();
    $this->form->update(['close_time' => now()]);

    $this->postJson(route('registrations.store', $this->form), [
        'data' => [$this->field->id => ['value' => 'Answer']],
    ])->assertForbidden();

    $this->assertDatabaseMissing('registrations', ['form_id' => $this->form->id]);
});

test('accepts a honeypot submission with invalid data and dispatches no registration event', function (): void {
    $settings = app(FormSettings::class);
    $settings->member_registration_form_id = $this->form->id;
    $settings->save();
    Event::fake([MemberRegistrationCreated::class, StudentRepRegistrationCreated::class]);

    $this->post(route('registrations.store', $this->form), [
        'website' => 'https://example.com',
        'data' => 'invalid',
    ])->assertRedirect()
        ->assertSessionHas('success', __('registrations.registration_success'))
        ->assertSessionHas('toast_description', __('registrations.check_email'));

    $this->assertDatabaseMissing('registrations', ['form_id' => $this->form->id]);
    $this->assertDatabaseMissing('field_responses', ['form_field_id' => $this->field->id]);
    Event::assertNotDispatched(MemberRegistrationCreated::class);
    Event::assertNotDispatched(StudentRepRegistrationCreated::class);
});

test('precognition still checks a field when the honeypot is filled', function (): void {
    $path = "data.{$this->field->id}.value";

    $this->withHeaders(['Precognition' => 'true', 'Precognition-Validate-Only' => $path])
        ->postJson(route('registrations.store', $this->form), [
            'website' => 'https://example.com',
            'data' => [$this->field->id => ['value' => ['invalid']]],
        ])->assertUnprocessable()->assertJsonValidationErrors($path);

    $this->assertDatabaseMissing('registrations', ['form_id' => $this->form->id]);
});

test('stores an anonymous response without linking the signed-in user', function (): void {
    $this->form->update(['is_anonymous' => true]);
    $user = makeUser($this->form->tenant);
    Log::spy();

    asUser($user)->post(route('registrations.store', $this->form), [
        'data' => [$this->field->id => ['value' => 'Answer']],
    ])->assertRedirect()
        ->assertSessionHas('success', __('registrations.success'))
        ->assertSessionMissing('toast_description');

    $answer = $this->form->registrations()->sole();
    expect($answer->user_id)->toBeNull();
    Log::shouldHaveReceived('info')->once()->with('Registration saved successfully', [
        'registration_id' => $answer->id,
        'form_id' => $this->form->id,
        'field_responses_count' => 1,
    ]);
    $this->assertDatabaseHas('field_responses', [
        'registration_id' => $answer->id,
        'form_field_id' => $this->field->id,
    ]);
});

test('an English form keeps its language after a Lithuanian page was opened in another tab', function (): void {
    $this->withSession(['lang' => 'lt'])
        ->postJson(route('registrations.store', ['form' => $this->form, 'lang' => 'en']), ['data' => [$this->field->id => ['value' => null]]])
        ->assertUnprocessable()->assertSee('Answer')->assertDontSee('Atsakymas');
});
