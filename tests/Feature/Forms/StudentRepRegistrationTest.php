<?php

use App\Enums\FormOptionSource;
use App\Events\StudentRepRegistrationCreated;
use App\Listeners\SendStudentRepRegistrationNotification;
use App\Mail\ConfirmStudentRepRegistration;
use App\Models\Duty;
use App\Models\FieldResponse;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Institution;
use App\Models\Registration;
use App\Models\ResponsibilityGrant;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\StudentRepRegistrationNotification;
use App\Settings\FormSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->institution = Institution::factory()->for($this->tenant)->create();
});

describe('StudentRepRegistrationCreated event dispatch', function (): void {
    test('event is dispatched when student rep form is submitted', function (): void {
        Event::fake([StudentRepRegistrationCreated::class]);

        $form = createStudentRepForm($this->tenant, $this->institution);

        // Configure the form in settings
        $settings = app(FormSettings::class);
        $settings->student_rep_registration_form_id = $form->id;
        $settings->save();

        // Get form fields for submission
        $fields = $form->formFields;
        $nameField = $fields->firstWhere('subtype', 'name');
        $emailField = $fields->firstWhere('subtype', 'email');
        $institutionField = $fields->first(fn ($f) => $f->resolvedOptionSource() === FormOptionSource::Institution);

        $response = asUser($this->user)->post(route('registrations.store', $form), [
            'data' => [
                $nameField->id => ['value' => 'Jonas Jonaitis'],
                $emailField->id => ['value' => 'jonas@example.com'],
                $institutionField->id => ['value' => $this->institution->id],
            ],
        ]);

        $response->assertRedirect();

        Event::assertDispatched(StudentRepRegistrationCreated::class, fn ($event) => $event->institution->id === $this->institution->id);
    });

    test('event is not dispatched for non-student-rep forms', function (): void {
        Event::fake([StudentRepRegistrationCreated::class]);

        // Create a regular form (not set as student rep form in settings)
        $form = Form::factory()->published()->create(['tenant_id' => $this->tenant->id]);

        $textField = FormField::factory()->create([
            'form_id' => $form->id,
            'type' => 'string',
            'subtype' => 'name',
            'is_required' => true,
        ]);

        asUser($this->user)->post(route('registrations.store', $form), [
            'data' => [
                $textField->id => ['value' => 'Test Value'],
            ],
        ]);

        Event::assertNotDispatched(StudentRepRegistrationCreated::class);
    });
});

describe('SendStudentRepRegistrationNotification listener', function (): void {
    test('one address gets a limited number of confirmations a day, while managers hear of every registration', function (): void {
        Mail::fake();
        Notification::fake();

        $manager = createInstitutionManager($this->tenant, $this->institution);
        $form = createStudentRepForm($this->tenant, $this->institution);

        foreach (['jonas@example.com', 'Jonas@Example.com', 'jonas@example.com ', 'jonas@example.com', 'ona@example.com'] as $email) {
            $registration = Registration::factory()->for($form)->create();
            foreach (['name' => 'Jonas Jonaitis', 'email' => $email] as $subtype => $value) {
                FieldResponse::factory()->for($registration)->for($form->formFields->firstWhere('subtype', $subtype))
                    ->create(['response' => ['value' => $value]]);
            }
            app(SendStudentRepRegistrationNotification::class)->handle(new StudentRepRegistrationCreated($registration, $this->institution));
        }

        Mail::assertSentCount(4);
        Mail::assertSent(ConfirmStudentRepRegistration::class, fn ($mail) => $mail->hasTo('ona@example.com'));
        Notification::assertSentToTimes($manager, StudentRepRegistrationNotification::class, 5);
    });

    test('a retry after a manager dispatch failure sends only the pending manager notification', function (): void {
        Mail::fake();

        $managers = [
            createInstitutionManager($this->tenant, $this->institution),
            createInstitutionManager($this->tenant, $this->institution),
        ];
        $form = createStudentRepForm($this->tenant, $this->institution);
        $registration = Registration::factory()->for($form)->create();
        foreach (['name' => 'Jonas Jonaitis', 'email' => 'jonas@example.com'] as $subtype => $value) {
            FieldResponse::factory()->for($registration)->for($form->formFields->firstWhere('subtype', $subtype))
                ->create(['response' => ['value' => $value]]);
        }

        $delivered = [];
        $attempts = 0;
        Notification::shouldReceive('send')->times(3)->andReturnUsing(function (User $manager, StudentRepRegistrationNotification $notification) use (&$attempts, &$delivered): void {
            if (++$attempts === 2) {
                throw new RuntimeException('Queue unavailable');
            }

            $delivered[] = $manager->id;
        });

        $listener = app(SendStudentRepRegistrationNotification::class);
        $event = new StudentRepRegistrationCreated($registration, $this->institution);
        expect(fn () => $listener->handle($event))->toThrow(RuntimeException::class, 'Queue unavailable');
        $listener->handle($event);

        Mail::assertSentTimes(ConfirmStudentRepRegistration::class, 1);
        expect($delivered)->toEqualCanonicalizing(array_map(fn (User $manager) => $manager->id, $managers));
    });

    test('confirmation email is sent to registrant', function (): void {
        Mail::fake();
        Notification::fake();

        $form = createStudentRepForm($this->tenant, $this->institution);

        $settings = app(FormSettings::class);
        $settings->student_rep_registration_form_id = $form->id;
        $settings->save();

        // Create a manager for the institution
        createInstitutionManager($this->tenant, $this->institution);

        $fields = $form->formFields;
        $nameField = $fields->firstWhere('subtype', 'name');
        $emailField = $fields->firstWhere('subtype', 'email');
        $institutionField = $fields->first(fn ($f) => $f->use_model_options);

        asUser($this->user)->post(route('registrations.store', $form), [
            'data' => [
                $nameField->id => ['value' => 'Jonas Jonaitis'],
                $emailField->id => ['value' => 'jonas@example.com'],
                $institutionField->id => ['value' => $this->institution->id],
            ],
        ]);

        Mail::assertSent(ConfirmStudentRepRegistration::class, fn ($mail) => $mail->hasTo('jonas@example.com'));
    });

    test('notification is sent to institution managers', function (): void {
        Mail::fake();
        Notification::fake();

        $form = createStudentRepForm($this->tenant, $this->institution);

        $settings = app(FormSettings::class);
        $settings->student_rep_registration_form_id = $form->id;
        $settings->save();

        $manager = createInstitutionManager($this->tenant, $this->institution);

        $fields = $form->formFields;
        $nameField = $fields->firstWhere('subtype', 'name');
        $emailField = $fields->firstWhere('subtype', 'email');
        $institutionField = $fields->first(fn ($f) => $f->use_model_options);

        asUser($this->user)->post(route('registrations.store', $form), [
            'data' => [
                $nameField->id => ['value' => 'Jonas Jonaitis'],
                $emailField->id => ['value' => 'jonas@example.com'],
                $institutionField->id => ['value' => $this->institution->id],
            ],
        ]);

        Notification::assertSentTo($manager, StudentRepRegistrationNotification::class);
    });
});

describe('registration is stored correctly', function (): void {
    test('registration and field responses are saved', function (): void {
        Event::fake([StudentRepRegistrationCreated::class]);

        $form = createStudentRepForm($this->tenant, $this->institution);

        $settings = app(FormSettings::class);
        $settings->student_rep_registration_form_id = $form->id;
        $settings->save();

        $fields = $form->formFields;
        $nameField = $fields->firstWhere('subtype', 'name');
        $emailField = $fields->firstWhere('subtype', 'email');
        $institutionField = $fields->first(fn ($f) => $f->use_model_options);

        asUser($this->user)->post(route('registrations.store', $form), [
            'data' => [
                $nameField->id => ['value' => 'Jonas Jonaitis'],
                $emailField->id => ['value' => 'jonas@example.com'],
                $institutionField->id => ['value' => $this->institution->id],
            ],
        ]);

        $this->assertDatabaseHas('registrations', [
            'form_id' => $form->id,
            'user_id' => $this->user->id,
        ]);

        $registration = Registration::where('form_id', $form->id)->first();

        $this->assertDatabaseHas('field_responses', [
            'registration_id' => $registration->id,
            'form_field_id' => $nameField->id,
        ]);

        $this->assertDatabaseHas('field_responses', [
            'registration_id' => $registration->id,
            'form_field_id' => $emailField->id,
        ]);
    });
});

// Helper function to create a student rep registration form
function createStudentRepForm(Tenant $tenant, Institution $institution): Form
{
    $form = Form::factory()->published()->create(['tenant_id' => $tenant->id]);

    FormField::factory()->create([
        'form_id' => $form->id,
        'type' => 'string',
        'subtype' => 'name',
        'label' => ['lt' => 'Vardas, pavardė', 'en' => 'Name'],
        'is_required' => true,
        'order' => 1,
    ]);

    FormField::factory()->create([
        'form_id' => $form->id,
        'type' => 'string',
        'subtype' => 'email',
        'label' => ['lt' => 'El. paštas', 'en' => 'Email'],
        'is_required' => true,
        'order' => 2,
    ]);

    FormField::factory()->create([
        'form_id' => $form->id,
        'type' => 'enum',
        'label' => ['lt' => 'Institucija', 'en' => 'Institution'],
        'is_required' => true,
        'order' => 3,
        'use_model_options' => true,
        'option_source' => FormOptionSource::Institution,
    ]);

    return $form->fresh(['formFields']);
}

/** A current holder of a duty that coordinates the padalinys' student representatives. */
function createInstitutionManager(Tenant $tenant, Institution $institution): User
{
    $user = User::factory()->create();

    $duty = Duty::factory()
        ->for($institution)
        ->hasAttached($user, ['start_date' => now()->subDay(), 'end_date' => now()->addDay()])
        ->create();

    ResponsibilityGrant::factory()->forDuty($duty)->forTenant($tenant)->create();

    return $user;
}

test('a rejected applicant address does not hold back the manager notice', function (): void {
    Notification::fake();
    $manager = createInstitutionManager($this->tenant, $this->institution);
    $form = createStudentRepForm($this->tenant, $this->institution);
    $registration = Registration::factory()->for($form)->create();
    foreach (['name' => 'Jonas Jonaitis', 'email' => 'rejected@example.com'] as $subtype => $value) {
        FieldResponse::factory()->for($registration)->for($form->formFields->firstWhere('subtype', $subtype))
            ->create(['response' => ['value' => $value]]);
    }
    Mail::shouldReceive('to')->andThrow(new RuntimeException('Rejected address'));

    expect(fn () => app(SendStudentRepRegistrationNotification::class)->handle(new StudentRepRegistrationCreated($registration, $this->institution)))
        ->toThrow(RuntimeException::class, 'Rejected address');

    Notification::assertSentTo($manager, StudentRepRegistrationNotification::class);
});
