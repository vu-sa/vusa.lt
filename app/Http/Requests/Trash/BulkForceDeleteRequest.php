<?php

namespace App\Http\Requests\Trash;

class BulkForceDeleteRequest extends BulkTrashRequest
{
    protected function ability(): string
    {
        return 'forceDelete';
    }
}
