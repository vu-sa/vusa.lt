<?php

namespace App\Actions\Schedulable;

use App\Actions\Notifications\RecordNotificationDelivery;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskReminderNotification;
use App\Tasks\Enums\ActionType;
use App\Tasks\Synchronizers\ReservationReviewTaskSynchronizer;

class TaskNotifier
{
    /**
     * Remind each task's audience, skipping anyone who deselected this interval on Pranešimų nustatymai.
     * Periodicity gap tasks are skipped: their "Ar vyko posėdis?" already asks, the overdue digest follows up.
     */
    public static function notifyDaysLeft(int $daysLeft): void
    {
        app(ReservationReviewTaskSynchronizer::class)->reconcileAll();

        $today = today();
        $latestDueDate = $today->copy()->addDays($daysLeft);
        $tasks = Task::with('users', 'taskable')
            ->where('due_date', '>=', $latestDueDate->copy()->subDays(2))
            ->where('due_date', '<', $latestDueDate->copy()->addDay())
            ->whereNull('completed_at')
            ->where(fn ($query) => $query->whereNull('action_type')->orWhere('action_type', '!=', ActionType::PeriodicityGap))
            ->get();

        foreach ($tasks as $task) {
            $recipients = $task->notifiableUsers()
                ->filter(fn (User $user): bool => in_array($daysLeft, $user->getTaskReminderDays(), true));

            $deadline = $task->due_date->toDateString();
            $remainingDays = (int) $today->diffInDays($task->due_date->copy()->startOfDay());

            RecordNotificationDelivery::each($recipients->map(fn (User $user) => fn (): bool => RecordNotificationDelivery::execute(
                "task-reminder:{$task->id}:{$deadline}:{$daysLeft}:{$user->id}",
                fn () => $user->notify(new TaskReminderNotification($task, $remainingDays)),
            )), rethrow: false);
        }
    }
}
