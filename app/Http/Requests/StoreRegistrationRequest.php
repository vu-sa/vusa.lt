<?php

namespace App\Http\Requests;

use App\Models\Form;
use App\Models\FormField;
use App\Rules\PlainName;
use App\Services\FormOptionResolver;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $form = $this->route('form');

        return $form instanceof Form && $form->isPublished() && ! $form->isClosed();
    }

    public function validatedDataForLockedForm(Form $form): ?array
    {
        // The editor can change the fields before the first registration is saved.
        $this->route()->setParameter('form', $form);
        abort_unless($this->authorize(), 403);

        if ($this->isHoneypotSubmission()) {
            return null;
        }

        return Validator::make($this->validated(), $this->rules(), [], $this->attributes())->validate()['data'];
    }

    public function rules(): array
    {
        if ($this->isHoneypotSubmission()) {
            return [];
        }

        $fields = $this->fields();
        $rules = ['data' => ['required', 'array:'.implode(',', $fields->modelKeys())]];

        foreach ($fields as $field) {
            $path = "data.{$field->id}";
            $rules[$path] = ['bail', $field->is_required ? 'required' : 'sometimes', 'array:value'];
            $rules["{$path}.value"] = [
                'bail',
                $field->is_required ? 'required' : Rule::when($this->exists($path), 'present', 'sometimes'),
                'nullable',
                ...$this->valueRules($field),
            ];
        }

        return $rules;
    }

    private function isHoneypotSubmission(): bool
    {
        return ! $this->isPrecognitive() && $this->filled('website');
    }

    public function attributes(): array
    {
        if ($this->isHoneypotSubmission()) {
            return [];
        }

        $attributes = [];

        foreach ($this->fields() as $field) {
            $label = $field->getTranslation('label', app()->getLocale());
            $attributes["data.{$field->id}"] = $label;
            $attributes["data.{$field->id}.value"] = $label;
        }

        return $attributes;
    }

    private function valueRules(FormField $field): array
    {
        return match ($field->type) {
            'string', 'text' => match ($field->subtype) {
                'email' => ['string', 'max:5000', 'email'],
                'name' => ['string', 'max:255', new PlainName],
                default => ['string', 'max:5000'],
            },
            'email' => ['string', 'email'],
            'number' => ['numeric'],
            'boolean' => $field->is_required ? ['boolean', 'accepted'] : ['boolean'],
            'date' => ['date'],
            'enum', 'select' => [$this->optionRule($field)],
            default => [Rule::prohibitedIf(true)],
        };
    }

    private function optionRule(FormField $field): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($field): void {
            if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
                $fail('validation.in')->translate();

                return;
            }

            if ($field->resolvedOptionSource() !== null) {
                $accepted = app(FormOptionResolver::class)->accepts($field, $value);
            } else {
                $options = collect($field->options ?? [])->map(fn ($option) => is_array($option) ? ($option['value'] ?? null) : $option);
                $accepted = $options->contains(fn ($option) => $option !== null && (string) $option === (string) $value);
            }

            if (! $accepted) {
                $fail('validation.in')->translate();
            }
        };
    }

    /** @return Collection<int, FormField> */
    private function fields(): Collection
    {
        $form = $this->route('form');

        return $form instanceof Form ? $form->loadMissing('formFields')->formFields : new Collection;
    }
}
