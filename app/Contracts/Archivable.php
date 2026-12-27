<?php

namespace App\Contracts;

interface Archivable
{
    public function isArchived(): bool;
}
