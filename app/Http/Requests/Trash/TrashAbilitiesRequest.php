<?php

namespace App\Http\Requests\Trash;

class TrashAbilitiesRequest extends TrashRecordsRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', $this->modelClass());
    }
}
