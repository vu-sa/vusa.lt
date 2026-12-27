<?php

namespace App\Listeners;

use App\Actions\Notifications\RecordNotificationDelivery;
use App\Actions\Notifications\SendRegistrationConfirmation;
use App\Enums\FormOptionSource;
use App\Enums\ResponsibilityPurpose;
use App\Events\MemberRegistrationCreated;
use App\Helpers\AddressivizeHelper;
use App\Mail\ConfirmMemberRegistration;
use App\Models\Duty;
use App\Models\FieldResponse;
use App\Models\Institution;
use App\Models\Tenant;
use App\Notifications\MemberRegistrationNotification;
use App\Services\ResponsibilityResolver;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SendMemberRegistrationNotification implements ShouldQueue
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
    public function handle(MemberRegistrationCreated $event): void
    {
        $form = $event->registration->form;

        $tenantField = $form->optionSourceField(FormOptionSource::Tenant);

        if (! $tenantField) {
            report('Tenant field not found in member registration form!');

            return;
        }

        $fieldResponses = FieldResponse::query()->with('formField')
            ->where('registration_id', $event->registration->id)->get();

        // find email field in field response (where form field subtype is email)
        $emailResponse = $fieldResponses->first(fn ($fieldResponse) => $fieldResponse->formField->subtype === 'email');

        $nameResponse = $fieldResponses->first(fn ($fieldResponse) => $fieldResponse->formField->subtype === 'name');

        $tenantResponse = $fieldResponses->first(fn ($fieldResponse) => $fieldResponse->formField->id === $tenantField->id);

        $tenantId = $tenantResponse?->getValue();
        $tenant = $tenantId === null ? null : Tenant::query()->find($tenantId);
        if (! $tenant) {
            report('Tenant not found for member registration!');

            return;
        }

        /** @var Institution|null $institution */
        $institution = $tenant->primary_institution;
        if (! $institution) {
            report('Primary institution not found for tenant!');

            return;
        }

        $mailableDuties = app(ResponsibilityResolver::class)->dutiesForTenant(ResponsibilityPurpose::MemberRegistration, $tenant);

        /** @var Duty|null $dutyContact */
        $dutyContact = $mailableDuties->first();

        if ($dutyContact === null) {
            Log::warning('No duty holds the member registration responsibility for this padalinys', [
                'event' => 'member_registration_notification_failed',
                'tenant_id' => $tenant->id,
                'institution_id' => $institution->id,
                'registration_id' => $event->registration->id,
            ]);

            // Skip sending the email completely when no appropriate duty is found
            return;
        }

        $registrationKey = "member-registration:{$event->registration->id}";
        $email = $emailResponse?->getValue();
        $name = (string) $nameResponse?->getValue();

        $deliveries = $mailableDuties->map(fn (Duty $mailableDuty) => fn (): bool => RecordNotificationDelivery::execute("{$registrationKey}:duty:{$mailableDuty->id}", function () use ($event, $name, $institution, $mailableDuty, $form): void {
            $notification = new MemberRegistrationNotification($event->registration->id, $name, $institution, $mailableDuty->email, $form->id);
            // A deactivated holder gets nothing, so the role inbox is mailed as if the duty were vacant.
            $holder = $mailableDuty->current_users()->where('users.is_active', true)->first();

            if ($holder === null) {
                Notification::sendNow(
                    Notification::route('mail', $mailableDuty->email),
                    $notification,
                    ['mail'],
                );

                return;
            }

            Notification::send($holder, $notification);
        }));

        if (is_string($email) && $email !== '') {
            $deliveries->prepend(fn (): bool => SendRegistrationConfirmation::execute(
                $registrationKey,
                $email,
                new ConfirmMemberRegistration(AddressivizeHelper::addressivizeEveryWord($name), $institution, $dutyContact),
            ));
        }

        RecordNotificationDelivery::each($deliveries);
    }
}
