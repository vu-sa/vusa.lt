<?php

namespace App\Http\Controllers;

use App\Enums\FormOptionSource;
use App\Events\MemberRegistrationCreated;
use App\Events\StudentRepRegistrationCreated;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\FieldResponse;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Institution;
use App\Models\Registration;
use App\Settings\FormSettings;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class RegistrationController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRegistrationRequest $request, Form $form): RedirectResponse
    {
        try {
            return DB::transaction(function () use ($request, $form) {
                $form = Form::query()->sharedLock()->findOrFail($form->id);
                $formData = $request->validatedDataForLockedForm($form);

                if ($formData === null) {
                    return $this->submissionSuccess($form);
                }

                $registration = new Registration;
                $registration->form()->associate($form);

                // Never trust the request for this: the endpoint is public and unauthenticated.
                $registration->user_id = $form->is_anonymous ? null : $request->user()?->id;

                /** @var Collection<int, FieldResponse> $fieldResponses */
                $fieldResponses = collect();

                $formFields = $form->formFields->keyBy(fn (FormField $field) => (string) $field->id);

                // Use foreach instead of collect()->each() so return statements work properly
                foreach ($formData as $key => $fieldData) {
                    // key represents the form field id, fieldData is the array with 'value' key
                    // Ensure consistent type casting for field IDs
                    $fieldId = (string) $key;

                    $formField = $formFields->get($fieldId);

                    if (! $formField) {
                        Log::error('Form field not found', [
                            'field_id' => $fieldId,
                            'form_id' => $form->id,
                            'available_fields' => $formFields->keys()->toArray(),
                        ]);

                        return back()->with('error', __('registrations.error'));
                    }

                    // Extract the value from the field data array
                    $responseValue = $fieldData['value'] ?? null;

                    /** @var FieldResponse $fieldResponse */
                    $fieldResponse = $formField->fieldResponses()->make([
                        'response' => ['value' => $responseValue],
                    ]);

                    $fieldResponses->push($fieldResponse);
                }

                // Save registration first
                $registration->save();

                // Save all field responses
                $registration->fieldResponses()->saveMany($fieldResponses);

                // Dispatch event if needed
                MemberRegistrationCreated::dispatchIf($form->id === app(FormSettings::class)->member_registration_form_id, $registration);

                // Dispatch student rep registration event if applicable
                $this->dispatchStudentRepRegistrationEvent($form, $registration, $fieldResponses);

                Log::info('Registration saved successfully', [
                    'registration_id' => $registration->id,
                    'form_id' => $form->id,
                    'field_responses_count' => $fieldResponses->count(),
                ]);

                return $this->submissionSuccess($form);
            });
        } catch (ValidationException|HttpExceptionInterface|ModelNotFoundException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Registration save failed', [
                'form_id' => $form->id,
                'exception' => $e::class,
            ]);

            return back()->with('error', __('registrations.error'));
        }
    }

    private function submissionSuccess(Form $form): RedirectResponse
    {
        if (! app(FormSettings::class)->isSpecialRegistrationForm($form->id)) {
            return back()->with('success', __('registrations.success'));
        }

        return back()->with([
            'success' => __('registrations.registration_success'),
            'toast_description' => __('registrations.check_email'),
            'toast_duration' => 8000,
        ]);
    }

    /**
     * Dispatch the student rep registration event if the form matches the setting.
     *
     * @param  Collection<int, FieldResponse>  $fieldResponses
     */
    private function dispatchStudentRepRegistrationEvent(Form $form, Registration $registration, Collection $fieldResponses): void
    {
        $formSettings = app(FormSettings::class);

        if ($form->id !== $formSettings->student_rep_registration_form_id) {
            return;
        }

        $institutionField = $form->optionSourceField(FormOptionSource::Institution);

        if (! $institutionField) {
            Log::warning('Student rep registration form missing institution field', [
                'form_id' => $form->id,
            ]);

            return;
        }

        // Find the institution from field responses
        $institutionResponse = $fieldResponses->first(fn (FieldResponse $fieldResponse) => $fieldResponse->formField->id === $institutionField->id);

        if (! $institutionResponse) {
            Log::warning('Student rep registration missing institution response', [
                'form_id' => $form->id,
                'registration_id' => $registration->id,
            ]);

            return;
        }

        $institutionId = null;
        $response = $institutionResponse->getAttribute('response');

        if (is_array($response) && array_key_exists('value', $response)) {
            $institutionId = $response['value'];
        }

        $institution = Institution::find($institutionId);

        if (! $institution) {
            Log::warning('Student rep registration institution not found', [
                'form_id' => $form->id,
                'registration_id' => $registration->id,
                'institution_id' => $institutionId,
            ]);

            return;
        }

        StudentRepRegistrationCreated::dispatch($registration, $institution);
    }
}
