<?php

namespace App\Http\Requests;

use App\Enums\FormOptionSource;
use App\Models\Form;
use App\Rules\SoftDeleteRules;
use App\Settings\SettingsSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateFormSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return app(SettingsSettings::class)->canUserManageSettings($this->user());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'member_registration_form_id' => ['nullable', 'ulid', SoftDeleteRules::existsLive('forms')],
            'student_rep_registration_form_id' => ['nullable', 'ulid', SoftDeleteRules::existsLive('forms')],
            'student_rep_institution_type_ids' => 'nullable|array',
            'student_rep_institution_type_ids.*' => ['integer', SoftDeleteRules::existsLive('institution_types')],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ([
                    'member_registration_form_id' => FormOptionSource::Tenant,
                    'student_rep_registration_form_id' => FormOptionSource::Institution,
                ] as $key => $source) {
                    if ($validator->errors()->has($key) || ! $this->filled($key)) {
                        continue;
                    }

                    $form = Form::with('formFields')->find($this->input($key));
                    if ($form?->optionSourceField($source) === null) {
                        $validator->errors()->add($key, __('settings.missing_form_option_source', ['source' => __($source->labelKey())]));
                    }
                }
            },
        ];
    }
}
