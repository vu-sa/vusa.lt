<?php

namespace App\Http\Requests;

use App\Models\EventType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;

class ReorderEventTypesRequest extends FormRequest
{
    /** @var Collection<int, EventType>|null */
    private ?Collection $resolvedEventTypes = null;

    /** Every event type whose position is sent must exist and be editable by the actor. */
    public function authorize(): bool
    {
        $eventTypes = $this->eventTypes();

        return $eventTypes->isNotEmpty()
            && $eventTypes->count() === collect($this->input('event_types', []))->pluck('id')->unique()->count()
            && $eventTypes->every(fn (EventType $eventType): bool => $this->user()->can('update', $eventType));
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'event_types' => ['required', 'array', 'max:200'],
            'event_types.*.id' => ['required', 'integer', 'distinct'],
            'event_types.*.sort_order' => ['required', 'integer', 'min:0'],
        ];
    }

    /** @return Collection<int, EventType> */
    public function eventTypes(): Collection
    {
        $ids = collect($this->input('event_types', []))
            ->pluck('id')
            ->filter(fn (mixed $id): bool => is_int($id) || (is_string($id) && ctype_digit($id)))
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        return $this->resolvedEventTypes ??= EventType::query()->whereKey($ids)->get();
    }
}
