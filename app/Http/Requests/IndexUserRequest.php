<?php

namespace App\Http\Requests;

class IndexUserRequest extends BaseIndexRequest
{
    #[\Override]
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $filters = $this->getFilters();

        if (array_key_exists('duplicates', $filters)) {
            $this->merge(['duplicates' => $filters['duplicates']]);
        }
    }

    /** @var array<int, array{id: string, desc: bool}> */
    #[\Override]
    protected array $defaultSorting = [
        ['id' => 'name', 'desc' => false],
    ];

    #[\Override]
    public function getSorting(): array
    {
        $sorting = parent::getSorting();

        if ($this->user()?->isSuperAdmin()) {
            return $sorting;
        }

        $filtered = array_values(array_filter(
            $sorting,
            fn (mixed $entry): bool => ! is_array($entry) || ($entry['id'] ?? null) !== 'last_action',
        ));

        return $filtered !== [] ? $filtered : $this->defaultSorting;
    }

    #[\Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'future_duty' => 'nullable|in:scheduled',
            'membership' => 'nullable|in:current,former',
            'duplicates' => 'nullable|in:possible',
        ];
    }
}
