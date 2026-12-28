<?php

namespace App\Services\Activity;

use App\Models\Activity;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Support\MorphMap;
use Illuminate\Support\Collection;

/**
 * Membership changes are logged when a term is scheduled, but only those who edit the institution
 * see its incoming holders. Everyone else reads about people who have actually started.
 */
class HideUpcomingHolders
{
    private const array RELATIONS = [
        Duty::class => 'current_or_upcoming_users',
        User::class => 'current_or_upcoming_duties',
    ];

    /**
     * @param  Collection<int, Activity>  $entries
     * @return Collection<int, Activity>
     */
    public function hide(Collection $entries, User $viewer): Collection
    {
        $pairs = $entries->filter($this->isMembershipChange(...))->flatMap($this->pairs(...));

        if ($pairs->isEmpty() || $viewer->isSuperAdmin()) {
            return $entries;
        }

        $duties = Duty::withTrashed()->with('institution')->findMany($pairs->pluck('duty')->unique())->keyBy('id');
        $managed = $duties->filter(fn (Duty $duty): bool => $duty->institution !== null && $viewer->can('update', $duty->institution));
        $started = Dutiable::query()
            ->where('dutiable_type', MorphMap::alias(User::class))
            ->whereIn('duty_id', $duties->keys())
            ->whereIn('dutiable_id', $pairs->pluck('user')->unique())
            ->whereDate('start_date', '<=', today())
            ->get(['duty_id', 'dutiable_id'])
            ->mapWithKeys(fn (Dutiable $term): array => ["{$term->duty_id}:{$term->dutiable_id}" => true]);

        $mayKnow = fn (array $pair): bool => $pair['user'] === (string) $viewer->id
            || $managed->has($pair['duty'])
            || $started->has("{$pair['duty']}:{$pair['user']}");

        return $entries->filter(function (Activity $activity) use ($mayKnow): bool {
            if (! $this->isMembershipChange($activity)) {
                return true;
            }

            $properties = $activity->properties->all();

            foreach (['attached', 'detached'] as $side) {
                $properties[$side] = array_values(array_filter(
                    $properties[$side] ?? [],
                    fn (array $item): bool => $mayKnow($this->pair($activity, $item)),
                ));
            }

            $activity->properties = collect($properties);

            return $properties['attached'] !== [] || $properties['detached'] !== [];
        })->values();
    }

    private function isMembershipChange(Activity $activity): bool
    {
        $relation = self::RELATIONS[$activity->subjectClass() ?? ''] ?? null;

        return $relation !== null && $activity->event === 'relation_updated' && $activity->properties?->get('relation') === $relation;
    }

    /** @return list<array{duty: string, user: string}> */
    private function pairs(Activity $activity): array
    {
        return array_map(
            fn (array $item): array => $this->pair($activity, $item),
            [...$activity->properties->get('attached', []), ...$activity->properties->get('detached', [])],
        );
    }

    /**
     * @param  array{id: string}  $item
     * @return array{duty: string, user: string}
     */
    private function pair(Activity $activity, array $item): array
    {
        return $activity->subjectClass() === Duty::class
            ? ['duty' => (string) $activity->subject_id, 'user' => (string) $item['id']]
            : ['duty' => (string) $item['id'], 'user' => (string) $activity->subject_id];
    }
}
