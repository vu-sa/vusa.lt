<?php

namespace App\Http\Requests\Trash;

class RelatedTrashRequest extends BulkTrashRequest
{
    protected function ability(): string
    {
        return 'restore';
    }
}
