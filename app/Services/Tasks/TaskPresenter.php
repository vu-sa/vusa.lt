<?php

namespace App\Services\Tasks;

use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Reservation;
use App\Models\Survey;
use App\Models\Task;
use App\Models\User;
use App\Tasks\Enums\ActionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;

final class TaskPresenter
{
    /** @return list<array{id: string, name: string, due_date: string|null, is_overdue: bool, taskable_type: string, taskable_id: string, taskable: array{id: string, name: string|null}|null, action_type: ActionType|null}> */
    public static function upcoming(User $user): array
    {
        return $user->tasks()
            ->whereNull('completed_at')
            ->where(fn (Builder $tasks) => $tasks->where('due_date', '<=', now()->addDays(14))
                ->orWhere(fn (Builder $undated) => $undated->whereNull('due_date')
                    ->where('action_type', ActionType::Approval)
                    ->whereMorphedTo('taskable', Survey::class)))
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->orderBy('tasks.id')
            ->with(['taskable' => fn (MorphTo $morphTo) => $morphTo->constrain([
                Institution::class => fn (Builder $query) => $query->select('id', 'name'),
                Meeting::class => fn (Builder $query) => $query->select('id', 'title'),
                Reservation::class => fn (Builder $query) => $query->select('id', 'name'),
                Survey::class => fn (Builder $query) => $query->select('id', 'name'),
                User::class => fn (Builder $query) => $query->select('id', 'name'),
            ])])
            ->take(3)
            ->get()
            ->map(fn (Task $task) => [
                'id' => $task->id,
                'name' => $task->name,
                'due_date' => $task->due_date?->toISOString(),
                'is_overdue' => $task->isOverdue(),
                'taskable_type' => $task->taskable_type ?? '',
                'taskable_id' => $task->taskable_id,
                'taskable' => $task->taskable === null ? null : [
                    'id' => (string) $task->taskable_id,
                    'name' => $task->taskable->getAttribute('title') ?? $task->taskable->getAttribute('name'),
                ],
                'action_type' => $task->action_type,
            ])->all();
    }
}
