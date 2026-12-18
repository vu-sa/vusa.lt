<?php

use App\Enums\FormOptionSource;
use App\Enums\ResponsibilityPurpose;
use App\Events\MemberRegistrationCreated;
use App\Listeners\SendMemberRegistrationNotification;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Institution;
use App\Models\Registration;
use App\Models\ResponsibilityGrant;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\MemberRegistrationNotification;
use App\Settings\FormSettings;
use Database\Factories\RoleFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Symfony\Component\Mailer\SentMessage;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::factory()->create();
    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->tenant->primary_institution_id = $this->institution->id;
    $this->tenant->save();

    $this->form = createMemberRegistrationForm($this->tenant);

    $settings = app(FormSettings::class);
    $settings->member_registration_form_id = $this->form->id;
    $settings->save();
    app()->forgetInstance(FormSettings::class);
});

// Inspect delivered envelopes, including their actual recipients.
function sentMail(): Collection
{
    $transport = app('mail.manager')->mailer('array')->getSymfonyTransport();

    return collect($transport->messages())->map(fn (SentMessage $sent) => [
        'recipients' => collect($sent->getOriginalMessage()->getTo())->map(fn ($address) => $address->getAddress())->all(),
        'subject' => $sent->getOriginalMessage()->getSubject(),
    ]);
}

function informChairMail(): array
{
    return sentMail()->first(fn (array $mail) => str_starts_with($mail['subject'], 'Nario registracija:'));
}

describe('coordinator mail recipient', function (): void {
    test('a failing staff mail does not block the others, and a retry sends only the failed one', function (): void {
        $first = Duty::factory()->for($this->institution)->create(['email' => 'first@vusa.lt', 'order' => 1]);
        $second = Duty::factory()->for($this->institution)->create(['email' => 'second@vusa.lt', 'order' => 2]);
        grantPurpose($first, ResponsibilityPurpose::MemberRegistration, $this->tenant);
        grantPurpose($second, ResponsibilityPurpose::MemberRegistration, $this->tenant);

        Event::fakeFor(fn () => submitMemberRegistration($this->form, $this->tenant), [MemberRegistrationCreated::class]);
        $registration = Registration::query()->where('form_id', $this->form->id)->sole();

        $fail = true;
        Event::listen(NotificationSending::class, function (NotificationSending $event) use (&$fail): void {
            if ($fail && $event->channel === 'mail' && $event->notification instanceof MemberRegistrationNotification
                && $event->notification->email === 'first@vusa.lt') {
                $fail = false;
                throw new RuntimeException('Staff mail failed');
            }
        });

        $listener = app(SendMemberRegistrationNotification::class);
        $event = new MemberRegistrationCreated($registration);
        expect(fn () => $listener->handle($event))->toThrow(RuntimeException::class, 'Staff mail failed')
            ->and(sentMail()->pluck('recipients')->flatten()->all())->toBe(['naujas.narys@example.com', 'second@vusa.lt']);

        $listener->handle($event);

        expect(sentMail()->pluck('recipients')->flatten()->all())->toBe(['naujas.narys@example.com', 'second@vusa.lt', 'first@vusa.lt']);
    });

    test('a deactivated holder does not stop the intake duty inbox from being mailed', function (): void {
        $holder = User::factory()->create(['email' => 'personal@gmail.com']);
        $holder->forceFill(['is_active' => false])->save();
        $duty = Duty::factory()
            ->for($this->institution)
            ->hasAttached($holder, ['start_date' => now()->subDay(), 'end_date' => now()->addYear(), 'additional_email' => null])
            ->create(['email' => 'intake@vusa.lt']);
        grantPurpose($duty, ResponsibilityPurpose::MemberRegistration, $this->tenant);

        submitMemberRegistration($this->form, $this->tenant);

        expect(informChairMail()['recipients'])->toBe(['intake@vusa.lt']);
    });

    test('a vacant intake duty still receives the standard registration email', function (): void {
        $duty = Duty::factory()->for($this->institution)->create(['email' => 'intake@vusa.lt']);
        grantPurpose($duty, ResponsibilityPurpose::MemberRegistration, $this->tenant);

        submitMemberRegistration($this->form, $this->tenant);

        expect(informChairMail()['recipients'])->toBe(['intake@vusa.lt'])
            ->and(sentMail())->toHaveCount(2);
    });

    test('notification is delivered to the intake duty inbox', function (): void {
        $user = User::factory()->create(['email' => 'personal@gmail.com']);
        $user->muteNotificationsUntil(now()->addDay());
        $duty = Duty::factory()
            ->for($this->institution)
            ->hasAttached($user, ['start_date' => now()->subDay(), 'end_date' => now()->addYear(), 'additional_email' => null])
            ->create(['name' => 'Naujų narių koordinatorius', 'email' => 'koordinatorius@mif.vusa.lt']);
        grantPurpose($duty, ResponsibilityPurpose::MemberRegistration, $this->tenant);

        submitMemberRegistration($this->form, $this->tenant);

        expect($duty->current_users()->first()->is($user))->toBeTrue();

        $mail = informChairMail();
        expect($mail)->not->toBeNull()
            ->and($mail['recipients'])->toBe(['koordinatorius@mif.vusa.lt'])
            ->and($mail['recipients'])->not->toContain('personal@gmail.com');

        // The registrant confirmation must be the only other message.
        expect(sentMail())->toHaveCount(2);
    });

    test('user holding more duties without additional emails still gets mail only to the intake duty email', function (): void {
        $user = User::factory()->create(['email' => 'personal@gmail.com']);
        $pivot = ['start_date' => now()->subDay(), 'end_date' => now()->addYear(), 'additional_email' => null];

        $coordinatorDuty = Duty::factory()
            ->for($this->institution)
            ->hasAttached($user, $pivot)
            ->create(['name' => 'Naujų narių koordinatorius', 'email' => 'koordinatorius@mif.vusa.lt']);
        grantPurpose($coordinatorDuty, ResponsibilityPurpose::MemberRegistration, $this->tenant);

        Duty::factory()
            ->for($this->institution)
            ->hasAttached($user, $pivot)
            ->create(['name' => 'Pirmininkas', 'email' => 'pirmininkas@vusa.lt']);

        Duty::factory()
            ->for($this->institution)
            ->hasAttached($user, $pivot)
            ->create(['name' => 'Narys', 'email' => null]);

        submitMemberRegistration($this->form, $this->tenant);

        $mail = informChairMail();
        expect($mail)->not->toBeNull()
            ->and($mail['recipients'])->toBe(['koordinatorius@mif.vusa.lt'])
            ->and($mail['recipients'])->not->toContain('pirmininkas@vusa.lt')
            ->and($mail['recipients'])->not->toContain('personal@gmail.com');
    });
});

describe('duty type grant for the own padalinys', function (): void {
    test('mails only the coordinator of the padalinys the member registered in', function (): void {
        $type = DutyType::factory()->create();
        $pivot = ['start_date' => now()->subDay(), 'end_date' => now()->addYear(), 'additional_email' => null];
        $here = Duty::factory()->for($this->institution)->hasAttached(User::factory(), $pivot)->create(['email' => 'zi@mif.vusa.lt']);
        $there = Duty::factory()->for(Institution::factory()->for(Tenant::factory()))->hasAttached(User::factory(), $pivot)->create(['email' => 'zi@chgf.vusa.lt']);
        $type->duties()->attach([$here->id, $there->id]);

        ResponsibilityGrant::factory()->forDutyType($type)->of(RoleFactory::forPurpose(ResponsibilityPurpose::MemberRegistration))->forOwnTenant()->create();

        submitMemberRegistration($this->form, $this->tenant);

        expect(informChairMail()['recipients'])->toBe(['zi@mif.vusa.lt'])
            ->and(sentMail()->flatMap(fn (array $mail) => $mail['recipients']))->not->toContain('zi@chgf.vusa.lt');
    });
});

function createMemberRegistrationForm(Tenant $tenant): Form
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
        'label' => ['lt' => 'Padalinys', 'en' => 'Unit'],
        'is_required' => true,
        'order' => 3,
        'use_model_options' => true,
        'option_source' => FormOptionSource::Tenant,
    ]);

    return $form->fresh(['formFields']);
}

function submitMemberRegistration(Form $form, Tenant $tenant): void
{
    $fields = $form->formFields;
    $nameField = $fields->firstWhere('subtype', 'name');
    $emailField = $fields->firstWhere('subtype', 'email');
    $tenantField = $fields->first(fn ($f) => $f->resolvedOptionSource() === FormOptionSource::Tenant);

    test()->post(route('registrations.store', $form), [
        'data' => [
            $nameField->id => ['value' => 'Naujas Narys'],
            $emailField->id => ['value' => 'naujas.narys@example.com'],
            $tenantField->id => ['value' => (string) $tenant->id],
        ],
    ])->assertRedirect();
}
