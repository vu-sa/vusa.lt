<?php

namespace App\Http\Requests\Trash;

use App\Support\TrashCollections;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Records picked in the trash of the `{collection}` route segment.
 */
abstract class TrashRecordsRequest extends FormRequest
{
    /** @var Collection<int, Model>|null */
    private ?Collection $resolvedRecords = null;

    /** @return class-string<Model> */
    public function modelClass(): string
    {
        return TrashCollections::MODELS[$this->route('collection')];
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['bail', 'required', 'distinct', function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) && ! is_int($value)) {
                    $fail(__('validation.string', ['attribute' => $attribute]));
                }
            }],
        ];
    }

    /** @return Collection<int, Model> only trashed records; unknown and live ids are left out */
    public function records(): Collection
    {
        if ($this->resolvedRecords === null) {
            $ids = array_filter((array) $this->input('ids', []), fn (mixed $id): bool => is_string($id) || is_int($id));

            /** @var Builder<Model> $query */
            $query = $this->modelClass()::query();
            $this->resolvedRecords = $query
                ->withoutGlobalScope(SoftDeletingScope::class)
                ->whereNotNull('deleted_at')
                ->whereKey(array_values($ids))
                ->get();
        }

        return $this->resolvedRecords;
    }
}
