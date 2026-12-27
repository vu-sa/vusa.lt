<?php

namespace App\Http\Requests\Trash;

use App\Actions\Trash\ResolveRelatedTrash;
use App\Support\TrashCollections;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BulkRestoreRequest extends BulkTrashRequest
{
    protected function ability(): string
    {
        return 'restore';
    }

    /** @return array<string, array<mixed>> */
    #[\Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Required institutions come on top of ResolveRelatedTrash::LIMIT.
            'related' => ['sometimes', 'array', 'max:'.ResolveRelatedTrash::LIMIT * 2],
            'related.*' => ['array:collection,id'],
            'related.*.collection' => ['required', 'string', Rule::in(ResolveRelatedTrash::COLLECTIONS)],
            'related.*.id' => ['required', 'string'],
        ];
    }

    /** @return list<callable(Validator): void> */
    #[\Override]
    public function after(): array
    {
        return [
            ...parent::after(),
            // The tree holds only what the actor may restore, so this is the authorization of `related` too.
            function (Validator $validator): void {
                if (! $this->has('related') || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $chosen = array_map(
                    fn (array $related): string => $related['collection'].':'.$related['id'],
                    array_values($this->input('related')),
                );
                $tree = ResolveRelatedTrash::execute($this->records(), $this->user());

                if (! ResolveRelatedTrash::accepts($tree['items'], $chosen)) {
                    $validator->errors()->add('related', __('trash.selection_changed'));
                }
            },
        ];
    }

    /** @return Collection<int, Model> */
    public function relatedRecords(): Collection
    {
        $records = new Collection;

        foreach (collect($this->validated('related', []))->groupBy('collection') as $collection => $chosen) {
            $records->push(...TrashCollections::MODELS[$collection]::query()
                ->withoutGlobalScope(SoftDeletingScope::class)
                ->whereNotNull('deleted_at')
                ->whereKey($chosen->pluck('id')->unique()->all())
                ->get()->all());
        }

        return $records;
    }
}
