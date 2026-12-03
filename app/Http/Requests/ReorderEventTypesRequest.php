<?php

namespace App\Http\Requests;

use App\Models\EventType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;

class ReorderEventTypesRequest extends FormRequest
{
    /** @var Collection<int, EventType>|null */
    private ?Collection $resolvedEventTypes = null;

    /** Unknown ids are a stale list, reported by the controller as a validation error rather than a 403. */
    public function authorize(): bool
    {
        $eventTypes = $this->eventTypes();

        return $eventTypes->isNotEmpty()
            && $eventTypes->every(fn (EventType $eventType): bool => $this->user()->can('update', $eventType));
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'max:1000'],
            'ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /** @return array<int, int> */
    public function orderedIds(): array
    {
        return array_map(intval(...), $this->validated('ids'));
    }

    /** @return Collection<int, EventType> */
    private function eventTypes(): Collection
    {
        $ids = collect($this->input('ids', []))
            ->filter(fn (mixed $id): bool => is_int($id) || (is_string($id) && ctype_digit($id)))
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        return $this->resolvedEventTypes ??= EventType::query()->whereKey($ids)->get();
    }
}
