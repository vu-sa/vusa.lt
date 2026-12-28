<?php

namespace App\Http\Requests;

use App\Enums\FormOptionSource;
use App\Http\Requests\Concerns\NormalizesFormSchedule;
use App\Http\Requests\Concerns\ValidatesFormChoices;
use App\Http\Requests\Concerns\ValidatesTenantScope;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFormRequest extends FormRequest
{
    use NormalizesFormSchedule, ValidatesFormChoices, ValidatesTenantScope;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|array',
            'name.lt' => 'nullable|string',
            'name.en' => 'nullable|string',
            'description' => 'array',
            'description.lt' => 'nullable|string',
            'description.en' => 'nullable|string',
            'path' => 'present|array:lt,en',
            'path.lt' => 'nullable|string',
            'path.en' => 'nullable|string',
            'tenant_id' => ['required', 'integer', 'exists:tenants,id', $this->tenantIdInAuthorizedScope('forms.create.padalinys')],
            'form_fields' => 'array',
            'form_fields.*.type' => 'required|string',
            'form_fields.*.label' => 'required|array',
            'form_fields.*.is_required' => 'boolean',
            'form_fields.*.order' => 'integer',
            ...$this->choiceRules(),
            // Everything below is persisted through CreateForm::FIELD_ATTRIBUTES.
            // Without a rule, safe() strips the key — which for `id` silently disabled the
            // "field belongs to this form" check in syncFormFields().
            'form_fields.*.id' => 'nullable', // int for persisted rows, 'new-*' string for unsaved ones
            'form_fields.*.description' => 'nullable|array',
            'form_fields.*.subtype' => 'nullable|string',
            'form_fields.*.default_value' => 'nullable',
            'form_fields.*.placeholder' => 'nullable|array',
            'form_fields.*.use_model_options' => 'nullable|boolean',
            'form_fields.*.option_source' => ['nullable', Rule::enum(FormOptionSource::class)],
            'publish_time' => 'nullable|date',
            'close_time' => 'nullable|date',
            'closed_message' => 'nullable|array:lt,en',
            'closed_message.lt' => 'nullable|string|max:1000',
            'closed_message.en' => 'nullable|string|max:1000',
            'is_anonymous' => 'sometimes|boolean',
        ];
    }
}
