<?php

namespace App\Support\Activity;

use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * Logs a change to child rows on their owner, as the labels a reader knows them by. For children
 * whose own columns are codes and ids; many-to-many relations use `LogsRelationshipChanges`.
 */
final class RelationLog
{
    /**
     * @template T
     *
     * @param  Closure(): list<string>  $labels  read before and after the change, so it must query afresh
     * @param  Closure(): T  $change
     * @return T
     */
    public static function around(Model $owner, string $relation, Closure $labels, Closure $change): mixed
    {
        // Creating a record already logs one entry; its first relations are part of it.
        if ($owner->wasRecentlyCreated) {
            return $change();
        }

        $before = $labels();
        $result = $change();
        $after = $labels();

        self::record(
            $owner,
            $relation,
            attached: self::items(array_values(array_diff($after, $before))),
            detached: self::items(array_values(array_diff($before, $after))),
        );

        return $result;
    }

    /**
     * For a change already known, such as one type set on many institutions at once.
     *
     * @param  list<array{id: string, label: string}>  $attached
     * @param  list<array{id: string, label: string}>  $detached
     */
    public static function record(Model $owner, string $relation, array $attached = [], array $detached = []): void
    {
        if ($attached === [] && $detached === []) {
            return;
        }

        activity()->performedOn($owner)->event('relation_updated')
            ->withProperties(['relation' => $relation, 'attached' => $attached, 'detached' => $detached])
            ->log('relation_updated');
    }

    /**
     * @param  list<string>  $labels
     * @return list<array{id: string, label: string}>
     */
    private static function items(array $labels): array
    {
        return array_map(fn (string $label): array => ['id' => $label, 'label' => $label], $labels);
    }
}
