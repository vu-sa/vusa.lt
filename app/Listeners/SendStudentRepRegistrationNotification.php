<?php

namespace App\Listeners;

use App\Actions\GetInstitutionManagers;
use App\Actions\Notifications\RecordNotificationDelivery;
use App\Actions\Notifications\SendRegistrationConfirmation;
use App\Events\StudentRepRegistrationCreated;
use App\Helpers\AddressivizeHelper;
use App\Mail\ConfirmStudentRepRegistration;
use App\Models\FieldResponse;
use App\Models\User;
use App\Notifications\StudentRepRegistrationNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SendStudentRepRegistrationNotification implements ShouldQueue
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(StudentRepRegistrationCreated $event): void
    {
        $form = $event->registration->form;
        $institution = $event->institution;

        $fieldResponses = FieldResponse::query()->with('formField')
            ->where('registration_id', $event->registration->id)->get();

        $emailResponse = null;
        $nameResponse = null;

        foreach ($fieldResponses as $fieldResponse) {
            $subtype = $fieldResponse->formField->subtype;

            if ($subtype === 'email' && $emailResponse === null) {
                $emailResponse = $fieldResponse;
            } elseif ($subtype === 'name' && $nameResponse === null) {
                $nameResponse = $fieldResponse;
            }

            if ($emailResponse !== null && $nameResponse !== null) {
                break;
            }
        }
        $email = $emailResponse?->getValue();
        $name = (string) $nameResponse?->getValue();
        if (! is_string($email) || $email === '' || $name === '') {
            Log::error('Missing email or name field in student rep registration', [
                'registration_id' => $event->registration->id,
                'form_id' => $form->id,
            ]);
        }

        // Get institution managers
        $managers = GetInstitutionManagers::execute($institution);

        if ($managers->isEmpty()) {
            Log::warning('No institution managers found for student rep registration notification', [
                'event' => 'student_rep_registration_notification_no_managers',
                'institution_id' => $institution->id,
                'institution_name' => $institution->name,
                'registration_id' => $event->registration->id,
                ...($form->is_anonymous ? [] : [
                    'registration_email' => $email,
                    'registration_name' => $name,
                ]),
            ]);
        }

        // Get the first manager for the confirmation email reply-to
        $primaryManager = $managers->first();

        $registrationKey = "student-rep-registration:{$event->registration->id}";
        $deliveries = $managers->map(fn (User $manager) => fn (): bool => RecordNotificationDelivery::execute(
            "{$registrationKey}:manager:{$manager->id}",
            fn () => Notification::send($manager, new StudentRepRegistrationNotification(
                (string) $event->registration->id,
                $name,
                $institution,
                $form->id,
            )),
        ));

        if (is_string($email) && $email !== '' && $name !== '') {
            $deliveries->prepend(fn (): bool => SendRegistrationConfirmation::execute(
                $registrationKey,
                $email,
                new ConfirmStudentRepRegistration(AddressivizeHelper::addressivizeEveryWord($name), $institution, $primaryManager),
            ));
        }

        $sent = RecordNotificationDelivery::each($deliveries);

        Log::info('Student rep registration notifications sent', [
            'registration_id' => $event->registration->id,
            'institution_id' => $institution->id,
            'deliveries_recorded' => $sent,
        ]);
    }
}
