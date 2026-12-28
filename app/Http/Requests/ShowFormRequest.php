<?php

namespace App\Http\Requests;

/** The registrations table on a form's page: `page`, `search`, `sort` and `filters` in its URL. */
class ShowFormRequest extends BaseIndexRequest
{
    #[\Override]
    protected int $defaultPerPage = 15;

    /** @var array<int, array{id: string, desc: bool}> */
    #[\Override]
    protected array $defaultSorting = [
        ['id' => 'created_at', 'desc' => true],
    ];

    /**
     * Answers to choice fields, keyed by field id.
     *
     * @return array<int|string, list<string>>
     */
    public function answerFilters(): array
    {
        $filters = [];

        foreach ($this->getFilters() as $fieldId => $values) {
            if (is_array($values)) {
                $filters[$fieldId] = array_values(array_map(strval(...), array_filter($values, is_scalar(...))));
            }
        }

        return array_filter($filters);
    }

    /** @return array{id: string, desc: bool} */
    public function order(): array
    {
        $order = $this->getSorting()[0] ?? null;

        return is_array($order) && is_scalar($order['id'] ?? null)
            ? ['id' => (string) $order['id'], 'desc' => (bool) ($order['desc'] ?? false)]
            : $this->defaultSorting[0];
    }
}
