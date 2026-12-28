<?php

namespace App\Services\Activity;

use App\Models\Activity;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Support\MorphMap;
use Illuminate\Support\Collection;

/**
 * Changes to who holds a duty are logged when they are scheduled, but only those who edit the
 * institution see its incoming holders and its secretaries. Everyone else reads about people who
 * have actually started.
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
        if ($viewer->isSuperAdmin()) {
            return $entries;
        }

        return $this->hideMemberships($this->hideByInstitution($entries, $viewer), $viewer);
    }

    /**
     * Edits of one term and secretary rosters, which only the institution's editors can see elsewhere.
     *
     * @param  Collection<int, Activity>  $entries
     * @return Collection<int, Activity>
     */
    private function hideByInstitution(Collection $entries, User $viewer): Collection
    {
        $restricted = $entries->filter(fn (Activity $activity): bool => $this->needsInstitutionEditor($activity, $viewer));

        if ($restricted->isEmpty()) {
            return $entries;
        }

        $managed = Institution::withTrashed()
            ->findMany($restricted->map($this->institutionId(...))->filter()->unique()->values())
            ->filter(fn (Institution $institution): bool => $viewer->can('update', $institution))
            ->keyBy('id');

        return $entries
            ->reject(fn (Activity $activity): bool => $restricted->contains('id', $activity->id) && ! $managed->has($this->institutionId($activity) ?? ''))
            ->values();
    }

    private function needsInstitutionEditor(Activity $activity, User $viewer): bool
    {
        if ($activity->subjectClass() === Institution::class) {
            return $activity->event === 'relation_updated' && $activity->properties?->get('relation') === 'secretaries';
        }

        if ($activity->subjectClass() !== Dutiable::class) {
            return false;
        }

        $term = $activity->subject;

        // A deleted term no longer says when it started, and withdrawing one before its start deletes it.
        return ! $term instanceof Dutiable
            || ($term->start_date->isAfter(today()) && (string) $term->dutiable_id !== (string) $viewer->id);
    }

    private function institutionId(Activity $activity): ?string
    {
        $subject = $activity->subject;

        return match (true) {
            $subject instanceof Institution => $subject->id,
            $subject instanceof Dutiable && $subject->duty !== null => $subject->duty->institution_id,
            $activity->root_subject_type === MorphMap::alias(Institution::class) => $activity->root_subject_id,
            default => null,
        };
    }

    /**
     * @param  Collection<int, Activity>  $entries
     * @return Collection<int, Activity>
     */
    private function hideMemberships(Collection $entries, User $viewer): Collection
    {
        $pairs = $entries->filter($this->isMembershipChange(...))->flatMap($this->pairs(...));

        if ($pairs->isEmpty()) {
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
