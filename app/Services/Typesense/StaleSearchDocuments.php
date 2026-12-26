<?php

namespace App\Services\Typesense;

use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\PublicMeeting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\LazyCollection;
use RuntimeException;
use Typesense\Documents;
use Typesense\Exceptions\ObjectNotFound;

class StaleSearchDocuments
{
    public function __construct(private readonly MeetingSearchLock $meetingLock) {}

    public function prune(Documents $documents, Model $model, string $key): int
    {
        $export = $documents->export(['include_fields' => 'id']);
        $removed = 0;

        foreach ($this->exportedIds($export)->chunk(250) as $chunk) {
            $ids = $chunk->all();
            $models = $this->query($model)->whereIn($model->qualifyColumn($key), $ids)->get()->keyBy($key);

            foreach ($ids as $id) {
                if (! $this->isSearchable($models->get($id))) {
                    $removed += (int) $this->deleteIfStale($documents, $model, $key, $id, $models->get($id));
                }
            }
        }

        return $removed;
    }

    /** @return LazyCollection<int, string> */
    private function exportedIds(string $export): LazyCollection
    {
        return LazyCollection::make(static function () use ($export): iterable {
            foreach (explode("\n", $export) as $line) {
                if (trim($line) === '') {
                    continue;
                }

                $document = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
                if (! is_string($document['id'] ?? null)) {
                    throw new RuntimeException('Typesense export returned a document without a string id.');
                }

                yield $document['id'];
            }
        });
    }

    /** @return Builder<Model> */
    private function query(Model $model): Builder
    {
        $query = $model->newQuery()->useWritePdo();

        return match (true) {
            $model instanceof PublicMeeting => $query->with('institutions.types'),
            $model instanceof AgendaItem => $query->with('meeting'),
            default => $query,
        };
    }

    private function isSearchable(?Model $model): bool
    {
        return $model !== null && (! method_exists($model, 'shouldBeSearchable') || $model->shouldBeSearchable());
    }

    private function deleteIfStale(Documents $documents, Model $model, string $key, string $id, ?Model $candidate): bool
    {
        $delete = function () use ($documents, $model, $key, $id): bool {
            $current = $this->query($model)->where($model->qualifyColumn($key), $id)->first();
            if ($current !== null && (string) $current->getAttribute($key) === $id && $this->isSearchable($current)) {
                return false;
            }

            try {
                $documents[$id]->delete();
            } catch (ObjectNotFound) {
                return false;
            }

            return true;
        };

        $meetingId = match (true) {
            $model instanceof Meeting => $id,
            $candidate instanceof AgendaItem => (string) $candidate->meeting_id,
            default => null,
        };

        return $meetingId === null ? $delete() : $this->meetingLock->run($meetingId, $delete);
    }
}
