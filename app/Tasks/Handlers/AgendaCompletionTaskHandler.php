<?php

namespace App\Tasks\Handlers;

use App\Enums\AgendaItemType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Task;
use App\Models\User;
use App\Services\MeetingCompletionService;
use App\Support\MorphMap;
use App\Tasks\DTOs\CreateTaskData;
use App\Tasks\Enums\ActionType;
use App\Tasks\MeetingAgendaTaskRoster;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Handles Agenda Completion tasks with progress tracking for meeting agenda items.
 *
 * Progress is measured with MeetingCompletionService according to governance scope:
 * a VU SA body needs only a decision; an external body also needs student_vote
 * and student_benefit. Auto-completes once every item qualifies.
 */
class AgendaCompletionTaskHandler extends BaseTaskHandler
{
    public function __construct(protected MeetingCompletionService $completionService) {}

    /**
     * @param  \Illuminate\Database\Eloquent\Collection<int, User>|Collection<int, User>  $users
     * @param  Collection<int, AgendaItem>|null  $agendaItems
     */
    public function findOrCreate(
        string $name,
        Meeting $meeting,
        \Illuminate\Database\Eloquent\Collection|Collection $users,
        ?string $dueDate = null,
        bool $skipDigest = false,
        ?Collection $agendaItems = null,
    ): Task {
        $existingTask = $this->findExistingTask($meeting);

        if ($existingTask) {
            return $this->syncTotalItems($existingTask, $meeting, $agendaItems);
        }

        $agendaItems ??= $meeting->agendaItems()->with('votes')->get();
        $totalItems = $agendaItems->count();
        $completedItems = $this->countCompletedItems($meeting, $agendaItems);

        $description = $this->generateDescription($meeting, $users);

        $data = CreateTaskData::withProgress(
            name: $name,
            taskable: $meeting,
            users: $users,
            dueDate: $dueDate,
            actionType: ActionType::AgendaCompletion,
            totalItems: $totalItems,
            description: $description,
        );

        $task = $this->create($data);

        if ($completedItems > 0) {
            $metadata = $task->metadata;
            $metadata['items_completed'] = $completedItems;
            $task->metadata = $metadata;
            $task->save();

            if ($totalItems > 0 && $completedItems >= $totalItems) {
                $this->complete($task, __('tasks.agenda_completion.all_items_completed'), skipDigest: $skipDigest);
            }
        }

        return $task;
    }

    /**
     * @param  Collection<int, User>  $users
     */
    protected function generateDescription(Meeting $meeting, Collection $users): string
    {
        $meeting->loadMissing('institutions');

        $institutionName = $meeting->institutions->first()->name ?? __('Nežinoma institucija');
        $meetingDate = $meeting->start_time->format('Y-m-d');
        $assigneeCount = $users->count();

        $parts = [];

        $parts[] = __('tasks.agenda_completion.meeting_context', [
            'institution' => $institutionName,
            'date' => $meetingDate,
        ]);

        if ($assigneeCount > 1) {
            $parts[] = __('tasks.agenda_completion.assignee_context', [
                'count' => $assigneeCount - 1,
            ]);
        }

        return implode(' ', $parts);
    }

    /** @param Collection<int, AgendaItem>|null $agendaItems */
    public function updateProgressForMeeting(
        Meeting $meeting,
        ?User $completedBy = null,
        bool $skipDigest = false,
        ?Collection $agendaItems = null,
        ?Task $task = null,
    ): bool {
        $task ??= $this->findExistingTask($meeting);

        if (! $task) {
            return false;
        }

        $agendaItems ??= $meeting->agendaItems()->with('votes')->get();
        $totalItems = $agendaItems->count();
        $completedItems = $this->countCompletedItems($meeting, $agendaItems);

        $metadata = $task->metadata ?? ['items_total' => 0, 'items_completed' => 0];
        $metadata['items_total'] = $totalItems;
        $metadata['items_completed'] = $completedItems;
        $task->metadata = $metadata;
        $task->save();

        if ($totalItems > 0 && $completedItems >= $totalItems) {
            $this->complete($task, __('tasks.agenda_completion.all_items_completed'), $completedBy, $skipDigest);

            return true;
        }

        return false;
    }

    public function findExistingTask(Meeting $meeting): ?Task
    {
        return Task::query()
            ->with('users')
            ->where('taskable_type', MorphMap::alias(Meeting::class))
            ->where('taskable_id', $meeting->getKey())
            ->where('action_type', ActionType::AgendaCompletion)
            ->whereNull('completed_at')
            ->first();
    }

    /** @param Collection<int, AgendaItem> $agendaItems */
    protected function countCompletedItems(Meeting $meeting, Collection $agendaItems): int
    {
        $requiresStudentPerspective = $meeting->requiresStudentPerspective();

        return $agendaItems
            ->filter(fn (AgendaItem $item): bool => $this->completionService->itemIsComplete($item, $requiresStudentPerspective))
            ->count();
    }

    /**
     * @return array{voting: int, informational: int, deferred: int, break: int, withdrawn: int, unset: int}
     */
    public function getAgendaItemTypeCounts(Meeting $meeting): array
    {
        $agendaItems = $meeting->relationLoaded('agendaItems') ? $meeting->agendaItems : $meeting->agendaItems()->get();

        return [
            AgendaItemType::Voting->value => $agendaItems->where('type', AgendaItemType::Voting)->count(),
            AgendaItemType::Informational->value => $agendaItems->where('type', AgendaItemType::Informational)->count(),
            AgendaItemType::Deferred->value => $agendaItems->where('type', AgendaItemType::Deferred)->count(),
            AgendaItemType::Break->value => $agendaItems->where('type', AgendaItemType::Break)->count(),
            AgendaItemType::Withdrawn->value => $agendaItems->where('type', AgendaItemType::Withdrawn)->count(),
            'unset' => $agendaItems->whereNull('type')->count(),
        ];
    }

    /** @param Collection<int, AgendaItem>|null $agendaItems */
    public function shouldReopenTask(Meeting $meeting, ?Collection $agendaItems = null): bool
    {
        $agendaItems ??= $meeting->agendaItems()->with('votes')->get();

        return $this->countCompletedItems($meeting, $agendaItems) < $agendaItems->count();
    }

    /** @param Collection<int, AgendaItem>|null $agendaItems */
    public function reopenIfNeeded(Meeting $meeting, ?Collection $agendaItems = null, bool $keepExistingWhenEmpty = true): ?Task
    {
        if ($meeting->trashed()) {
            return null;
        }

        return DB::transaction(function () use ($meeting, $agendaItems, $keepExistingWhenEmpty): ?Task {
            $completedTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Meeting::class))
                ->where('taskable_id', $meeting->getKey())
                ->where('action_type', ActionType::AgendaCompletion)
                ->whereNotNull('completed_at')
                ->whereNull('cancelled_at')
                ->latest('completed_at')
                ->lockForUpdate()
                ->first();

            if ($completedTask === null) {
                return null;
            }

            $agendaItems ??= $meeting->agendaItems()->with('votes')->get();
            if (! $this->shouldReopenTask($meeting, $agendaItems)) {
                $this->syncTotalItems($completedTask, $meeting, $agendaItems);

                return null;
            }

            $completedTask->completed_at = null;

            MeetingAgendaTaskRoster::refresh($completedTask, $meeting, $keepExistingWhenEmpty);
            $completedTask->due_date = $meeting->start_time->copy()->addDays(7)->startOfDay();

            return $this->syncTotalItems($completedTask, $meeting, $agendaItems);
        });
    }

    /** @param Collection<int, AgendaItem>|null $agendaItems */
    protected function syncTotalItems(Task $task, Meeting $meeting, ?Collection $agendaItems = null): Task
    {
        $agendaItems ??= $meeting->agendaItems()->with('votes')->get();
        $totalItems = $agendaItems->count();
        $completedItems = $this->countCompletedItems($meeting, $agendaItems);

        $metadata = $task->metadata ?? ['items_total' => 0, 'items_completed' => 0];
        $metadata['items_total'] = $totalItems;
        $metadata['items_completed'] = $completedItems;
        $task->metadata = $metadata;
        $task->save();

        return $task;
    }
}
