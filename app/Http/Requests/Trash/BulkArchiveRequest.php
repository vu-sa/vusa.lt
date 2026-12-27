<?php

namespace App\Http\Requests\Trash;

use Illuminate\Database\Eloquent\Model;

class BulkArchiveRequest extends BulkTrashRequest
{
    protected function ability(): string
    {
        return 'restore';
    }

    /** `unarchive` rather than `archive`: the same permission, and a record archived before it was trashed passes too. */
    #[\Override]
    public function authorize(): bool
    {
        return parent::authorize()
            && $this->records()->every(fn (Model $record): bool => $this->user()->can('unarchive', $record));
    }
}
