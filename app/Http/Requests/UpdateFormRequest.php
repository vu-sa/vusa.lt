<?php

namespace App\Http\Requests;

use App\Enums\FormOptionSource;
use App\Http\Requests\Concerns\ValidatesTenantScope;
use App\Models\FormField;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UpdateFormRequest extends FormRequest
{
    use ValidatesTenantScope;

    #[\Override]
    protected function prepareForValidation()
    {
        $publishTime = $this->input('publish_time');

        // Only process publish_time if it's not null
        if ($publishTime !== null) {
            $this->merge([
                'publish_time' => is_string($publishTime)
                    ? Carbon::createFromTimestamp(strtotime($publishTime), 'Europe/Vilnius')
                    : Carbon::createFromTimestampMs($publishTime, 'Europe/Vilnius'),
            ]);
        }
    }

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
            'path' => 'required|array',
            'tenant_id' => ['required', 'integer', 'exists:tenants,id', $this->tenantIdInAuthorizedScope('forms.update.padalinys')],
            'form_fields' => 'present|array',
            'form_fields.*.type' => 'required|string',
            'form_fields.*.label' => 'required|array',
            'form_fields.*.is_required' => 'boolean',
            'form_fields.*.order' => 'integer',
            'form_fields.*.options' => 'nullable|array',
            // Everything below is persisted through FormController::FORM_FIELD_ATTRIBUTES.
            // Keep the ID in validated input so the controller can check field ownership.
            'form_fields.*.id' => ['nullable', function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && str_starts_with($value, 'new-')) {
                    return;
                }

                if ((! is_int($value) && ! is_string($value)) || filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                    $fail('validation.integer')->translate();
                }
            }],
            'form_fields.*.description' => 'nullable|array',
            'form_fields.*.subtype' => 'nullable|string',
            'form_fields.*.default_value' => 'nullable',
            'form_fields.*.placeholder' => 'nullable|array',
            'form_fields.*.use_model_options' => 'nullable|boolean',
            'form_fields.*.option_source' => ['nullable', Rule::enum(FormOptionSource::class)],
            'publish_time' => 'nullable|date',
        ];
    }

    /** @param Collection<int, FormField> $existingFields */
    public function validateAnsweredFields(Collection $existingFields, int $uniqueIdCount): void
    {
        $submittedFields = $this->validated('form_fields');
        if (count($submittedFields) !== $uniqueIdCount || $uniqueIdCount !== $existingFields->count()) {
            throw ValidationException::withMessages(['form_fields' => __('forms.validation.answered_structure')]);
        }

        foreach ($submittedFields as $index => $attributes) {
            $field = $existingFields->get((int) $attributes['id']);
            $draft = clone $field;
            $draft->fill(collect($attributes)->only(['type', 'subtype', 'use_model_options', 'option_source', 'is_required', 'options'])->all());

            $changedAttributes = [
                'type' => $draft->isDirty('type'),
                'subtype' => (string) $draft->subtype !== (string) $field->subtype,
                'use_model_options' => $draft->isDirty('use_model_options'),
                'option_source' => $draft->resolvedOptionSource() !== $field->resolvedOptionSource(),
            ];

            foreach ($changedAttributes as $attribute => $changed) {
                if ($changed) {
                    throw ValidationException::withMessages(["form_fields.{$index}.{$attribute}" => __('forms.validation.answered_structure')]);
                }
            }

            if ($draft->is_required && ! $field->is_required) {
                throw ValidationException::withMessages(["form_fields.{$index}.is_required" => __('forms.validation.answered_structure')]);
            }

            $remainingValues = self::choiceValues($draft);
            foreach (self::choiceValues($field) as $value) {
                $position = array_search($value, $remainingValues, true);
                if ($position === false) {
                    throw ValidationException::withMessages(["form_fields.{$index}.options" => __('forms.validation.answered_choices')]);
                }
                unset($remainingValues[$position]);
            }
        }
    }

    private static function choiceValues(FormField $field): array
    {
        return array_map(function ($choice) {
            $value = is_array($choice) ? ($choice['value'] ?? null) : $choice;

            return is_int($value) || is_float($value) || $value === null ? (string) $value : $value;
        }, $field->options ?? []);
    }
}
