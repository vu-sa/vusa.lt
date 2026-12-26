<?php

namespace App\Services\Typesense;

use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\Engine;
use Laravel\Scout\Engines\TypesenseEngine;
use Typesense\Client;

class MeetingSearchEngine extends TypesenseEngine
{
    public static function resolve(): Engine
    {
        $engine = app(EngineManager::class)->engine('typesense');

        if (! $engine instanceof TypesenseEngine) {
            return $engine;
        }

        $config = config('scout.typesense');

        return new self(new Client($config['client-settings']), $config['max_total_results'] ?? 1000, $config);
    }

    public function update($models): void
    {
        /** @var Collection<int, Meeting|AgendaItem> $changed */
        $changed = $models;

        foreach ($changed->groupBy(fn (Meeting|AgendaItem $model): string => $this->meetingId($model)) as $meetingId => $group) {
            $group->first()->getConnection()->afterCommit(fn () => app(MeetingSearchLock::class)->run((string) $meetingId, fn () => $this->updateFresh($group)));
        }
    }

    /**
     * A worker may have loaded its models before a restrictive save took the lock, so they are read again.
     *
     * @param  Collection<int, Meeting|AgendaItem>  $models
     */
    private function updateFresh(Collection $models): void
    {
        $freshModels = $models->first()->newQueryWithoutScopes()->withSearchableRelations()->useWritePdo()
            ->whereKey($models->modelKeys())->get()->keyBy(fn (Meeting|AgendaItem $model): string => (string) $model->getKey());

        [$searchable, $stale] = $models->partition(fn (Meeting|AgendaItem $model): bool => $this->isSearchable($freshModels->get((string) $model->getKey())));

        if ($stale->isNotEmpty()) {
            parent::delete($stale);
        }

        parent::update($searchable->map(fn (Meeting|AgendaItem $model) => $freshModels->get((string) $model->getKey()))->values());
    }

    private function isSearchable(Meeting|AgendaItem|null $model): bool
    {
        return $model !== null
            && ! ($model instanceof Meeting && $model->trashed())
            && $model->shouldBeSearchable();
    }

    private function meetingId(Meeting|AgendaItem $model): string
    {
        return (string) ($model instanceof AgendaItem ? $model->meeting_id : $model->getKey());
    }

    public function delete($models): void
    {
        /** @var Collection<int, Meeting|AgendaItem> $models */
        foreach ($models as $model) {
            app(MeetingSearchLock::class)->run($this->meetingId($model), fn () => parent::delete(new Collection([$model])));
        }
    }
}
