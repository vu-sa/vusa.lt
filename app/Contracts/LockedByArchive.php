<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Model;

interface LockedByArchive
{
    /** @return iterable<Model|null> */
    public function archiveParents(): iterable;
}
