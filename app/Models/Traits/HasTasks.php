<?php

namespace App\Models\Traits;

use App\Models\Task;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasTasks
{
    /**
     * A task exists to get something done about this record, so it goes when the record does —
     * including on a soft delete, where an orphaned task would otherwise keep nagging assignees
     * about something they can no longer open. A restored meeting gets its open agenda task back
     * (MeetingTaskSubscriber); for other records `tasks:repopulate` recreates the automatic ones.
     */
    protected static function bootHasTasks(): void
    {
        static::deleting(function (Model $model): void {
            // Queried rather than read off the relation so the closure stays typed to Model,
            // and iterated rather than mass-deleted: Task detaches its assignees in its own
            // `deleting` hook, and task_user.task_id is a RESTRICT foreign key.
            Task::query()
                ->where('taskable_type', $model->getMorphClass())
                ->where('taskable_id', $model->getKey())
                ->get()
                ->each
                ->delete();
        });
    }

    /** @return MorphMany<Task, $this> */
    public function tasks(): MorphMany
    {
        return $this->morphMany(Task::class, 'taskable');
    }
}
