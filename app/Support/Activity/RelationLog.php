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

        $attached = array_values(array_diff($after, $before));
        $detached = array_values(array_diff($before, $after));

        if ($attached !== [] || $detached !== []) {
            activity()->performedOn($owner)->event('relation_updated')
                ->withProperties(['relation' => $relation, 'attached' => self::items($attached), 'detached' => self::items($detached)])
                ->log('relation_updated');
        }

        return $result;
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
