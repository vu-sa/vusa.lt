<?php

namespace App\Support\Archive;

use App\Contracts\Archivable;
use App\Contracts\LockedByArchive;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;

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

        return self::parent($record, $relation);
    }

    /** A trashed parent keeps its lock, so one the plain relation hides is looked up again. */
    public static function parent(Model $record, string $relation): ?Model
    {
        $parent = $record->loadMissing($relation)->getRelation($relation);

        if ($parent !== null) {
            return $parent;
        }

        $parent = $record->load([
            $relation => fn (Relation $query) => $query instanceof MorphTo ? $query->withTrashed() : $query->withoutGlobalScope(SoftDeletingScope::class),
        ])->getRelation($relation);
        $record->setRelation($relation, null);

        return $parent;
    }
}
