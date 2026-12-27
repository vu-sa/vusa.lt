<?php

namespace App\Contracts;

/** A record whose past would be hidden with it in the trash, so it is archived instead. */
interface KeepsHistory extends Archivable
{
    /** @return array<string, int> translation key of the noun => how many there are */
    public function historyCounts(): array;
}
