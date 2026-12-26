<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Part of a user's cached Gantt access key; a new revision drops that access at once. */
final class GanttAccessRevision
{
    private const string PREFIX = 'gantt-access:user-rev:';

    public static function current(int|string $userId): string
    {
        return (string) Cache::get(self::PREFIX.$userId, '0');
    }

    public static function forget(int|string $userId): void
    {
        Cache::forever(self::PREFIX.$userId, Str::uuid()->toString());
    }
}
