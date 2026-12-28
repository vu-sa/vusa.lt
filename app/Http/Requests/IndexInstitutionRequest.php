<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class IndexInstitutionRequest extends BaseIndexRequest
{
    /** Preserves the page size this listing used before getPerPage() centralised it. */
    #[\Override]
    protected int $defaultPerPage = 15;

    /** @var array<int, array{id: string, desc: bool}> */
    #[\Override]
    protected array $defaultSorting = [
        ['id' => 'name', 'desc' => false],
    ];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'attention' => ['sometimes', 'accepted'],
            'attention_tenants' => ['required_with:attention', 'array', 'list', 'max:100'],
            'attention_tenants.*' => ['integer', 'distinct', 'exists:tenants,id'],
            'attention_types' => ['sometimes', 'required', 'array', 'list', 'max:100'],
            'attention_types.*' => ['integer', 'distinct', Rule::exists('institution_types', 'id')->withoutTrashed()],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        foreach (['attention_tenants', 'attention_types'] as $key) {
            $value = $this->query($key);
            if (is_string($value)) {
                $this->merge([$key => explode(',', $value)]);
            }
        }
    }
}
