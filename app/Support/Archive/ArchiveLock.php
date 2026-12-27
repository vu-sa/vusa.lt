<?php

namespace App\Support\Archive;

use App\Contracts\Archivable;
use App\Contracts\LockedByArchive;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

final class ArchiveLock
{
    public const string CODE = 'archived_record';

    public static function blocks(mixed $record): bool
    {
        if ($record instanceof Archivable) {
            return $record->isArchived();
        }

        if (! $record instanceof LockedByArchive) {
            return false;
        }

        $hasParent = false;

        foreach ($record->archiveParents() as $parent) {
            if ($parent === null) {
                continue;
            }

            $hasParent = true;

            if (! self::blocks($parent)) {
                return false;
            }
        }

        return $hasParent;
    }

    public static function denial(): Response
    {
        return Response::deny(__('common.archive.locked'), self::CODE);
    }

    public static function authorize(mixed $record): void
    {
        if (self::blocks($record)) {
            self::denial()->authorize();
        }
    }

    public static function morphParent(Model $record, string $relation): ?Model
    {
        $type = $record->getAttribute($relation.'_type');
        $class = is_string($type) ? Relation::getMorphedModel($type) ?? $type : null;

        if ($class === null || (! is_a($class, Archivable::class, true) && ! is_a($class, LockedByArchive::class, true))) {
            return null;
        }

        return $record->loadMissing($relation)->getRelation($relation);
    }
}
