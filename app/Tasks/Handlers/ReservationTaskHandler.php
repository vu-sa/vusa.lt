<?php

namespace App\Tasks\Handlers;

use App\Models\Task;
use App\Models\User;
use App\Tasks\DTOs\CreateTaskData;
use App\Tasks\Enums\ActionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReservationTaskHandler extends BaseTaskHandler
{
    /**
     * @param  Collection<int, User>  $users
     */
    public function findOrCreate(
        ActionType $actionType,
        string $name,
        Model $model,
        Collection $users,
        ?string $dueDate = null,
    ): Task {
        $this->assertSupportedActionType($actionType);

        $existingTask = $this->findExistingTask($model, $actionType);

        if ($existingTask) {
            return $this->incrementTotalItems($existingTask, $dueDate);
        }

        $data = CreateTaskData::withProgress(
            name: $name,
            taskable: $model,
            users: $users,
            dueDate: $dueDate,
            actionType: $actionType,
            totalItems: 1,
        );

        return $this->create($data);
    }

    public function incrementProgress(Task $task, string $resourceName): bool
    {
        $completed = $task->incrementProgress();

        if ($completed) {
            $this->notifyUsersOfCompletion(
                $task,
                __('All items have been processed'),
            );
        }

        return $completed;
    }

    public function incrementProgressForModel(Model $reservation, ActionType $actionType, string $resourceName): bool
    {
        $this->assertSupportedActionType($actionType);

        $task = $this->findExistingTask($reservation, $actionType);

        if (! $task) {
            return false;
        }

        return $this->incrementProgress($task, $resourceName);
    }

    public function findExistingTask(Model $model, ActionType $actionType): ?Task
    {
        $this->assertSupportedActionType($actionType);

        return Task::query()
            ->with('users')
            ->where('taskable_type', $model->getMorphClass())
            ->where('taskable_id', $model->getKey())
            ->where('action_type', $actionType)
            ->whereNull('completed_at')
            ->first();
    }

    protected function incrementTotalItems(Task $task, ?string $dueDate): Task
    {
        return DB::transaction(function () use ($task, $dueDate): Task {
            $locked = Task::query()->whereKey($task->getKey())->lockForUpdate()->firstOrFail();
            $task->setRawAttributes($locked->getAttributes(), true);

            $metadata = $task->metadata ?? ['items_total' => 0, 'items_completed' => 0];
            $metadata['items_total'] = ($metadata['items_total'] ?? 0) + 1;
            $task->metadata = $metadata;

            if ($dueDate) {
                $parsedDueDate = Carbon::parse($dueDate);
                if (! $task->due_date || $parsedDueDate->greaterThan($task->due_date)) {
                    $task->due_date = $parsedDueDate;
                }
            }

            $task->save();

            return $task;
        });
    }

    private function assertSupportedActionType(ActionType $actionType): void
    {
        if (! in_array($actionType, [ActionType::Pickup, ActionType::Return], true)) {
            throw new \InvalidArgumentException("Unsupported reservation task action type: {$actionType->value}");
        }
    }
}
