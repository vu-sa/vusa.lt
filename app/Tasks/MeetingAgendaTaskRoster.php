<?php

namespace App\Tasks;

use App\Actions\ResolveTaskAssignees;
use App\Models\Meeting;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;

final class MeetingAgendaTaskRoster
{
    /** @param Collection<int, User>|null $assignees */
    public static function refresh(Task $task, Meeting $meeting, bool $keepExistingWhenEmpty, ?Collection $assignees = null): void
    {
        $assignees ??= ResolveTaskAssignees::forMeeting($meeting);

        if ($keepExistingWhenEmpty && $assignees->isEmpty()) {
            return;
        }

        $ids = $assignees->pluck('id');
        if ($task->relationLoaded('users') && $task->users->pluck('id')->sort()->values()->all() === $ids->sort()->values()->all()) {
            return;
        }

        $task->users()->syncOrFail($ids);
        $task->unsetRelation('users');
    }
}
