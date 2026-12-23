<?php

namespace App\Http\Requests\Trash;

class BulkRestoreRequest extends BulkTrashRequest
{
    protected function ability(): string
    {
        return 'restore';
    }
}
