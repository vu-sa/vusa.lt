<?php

namespace App\Http\Requests\Trash;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Validator;

/**
 * A bulk action over trashed records: one outside the actor's scope refuses the whole batch.
 */
abstract class BulkTrashRequest extends TrashRecordsRequest
{
    /** The policy ability every selected record must pass. */
    abstract protected function ability(): string;

    public function authorize(): bool
    {
        // Whatever was found is always checked; ids that match nothing are the validator's to report.
        return $this->records()->every(fn (Model $record): bool => $this->user()->can($this->ability(), $record));
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $this->records()->count() !== count($this->input('ids'))) {
                    $validator->errors()->add('ids', __('trash.selection_changed'));
                }
            },
        ];
    }
}
