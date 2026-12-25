<?php

namespace App\Models\Traits;

use App\Models\Task;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasTasks
{
    /**
     * Soft delete drops only open tasks so completed and cancelled history survives.
     * Permanent delete (including from the trash) and non-soft-deletable models drop all tasks.
     */
    protected static function bootHasTasks(): void
    {
        static::deleting(function (Model $model): void {
            $query = Task::query()
                ->where('taskable_type', $model->getMorphClass())
                ->where('taskable_id', $model->getKey());

            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                $query->whereNull('completed_at')->whereNull('cancelled_at');
            }

            // Deleted per model: Task detaches assignees in `deleting`, and task_user.task_id is RESTRICT.
            $query->get()->each->delete();
        });
    }

    /** @return MorphMany<Task, $this> */
    public function tasks(): MorphMany
    {
        return $this->morphMany(Task::class, 'taskable');
    }
}
