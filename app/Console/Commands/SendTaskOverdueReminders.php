<?php

namespace App\Console\Commands;

use App\Actions\Notifications\RecordNotificationDelivery;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskOverdueNotification;
use App\Tasks\Synchronizers\ReservationReviewTaskSynchronizer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sends the full overdue list weekly when something became overdue since the person's last summary,
 * otherwise at most once every four weeks.
 */
#[Description('Send overdue summaries for new overdue tasks or after four weeks')]
#[Signature('notifications:task-overdue-reminders')]
class SendTaskOverdueReminders extends Command
{
    public function handle(): int
    {
        app(ReservationReviewTaskSynchronizer::class)->reconcileAll();

        $overdueTasks = Task::query()
            ->with('users', 'taskable')
            ->overdue()
            ->get();

        $tasksByUser = [];
        $audienceMemo = collect();
        foreach ($overdueTasks as $task) {
            foreach ($task->notifiableUsers($audienceMemo) as $user) {
                $tasksByUser[$user->id][] = $task;
            }
        }

        $now = now();
        $isoWeek = $now->format('o-\\WW');
        $lastSummaries = DB::table('notifications')
            ->where('type', TaskOverdueNotification::class)
            ->where('notifiable_type', (new User)->getMorphClass())
            ->whereIn('notifiable_id', array_keys($tasksByUser))
            ->where('created_at', '>=', $now->copy()->subDays(27))
            ->groupBy('notifiable_id')
            ->selectRaw('notifiable_id, MAX(created_at) AS last_summary_at')
            ->pluck('last_summary_at', 'notifiable_id');
        $users = User::whereKey(array_keys($tasksByUser))->get()->keyBy('id');

        $sentCount = RecordNotificationDelivery::each(collect($tasksByUser)->map(
            fn (array $tasks, string $userId) => function () use ($tasks, $userId, $users, $lastSummaries, $isoWeek): bool {
                $user = $users->get($userId);
                $lastSummary = $lastSummaries->get($userId);
                $tasks = collect($tasks);

                if ($user === null || ($lastSummary !== null && ! $tasks->contains(
                    fn (Task $task): bool => $task->overdueSince()?->max($task->created_at)->gt(Carbon::parse($lastSummary)) ?? false,
                ))) {
                    return false;
                }

                return RecordNotificationDelivery::execute(
                    "task-overdue:{$userId}:{$isoWeek}",
                    fn () => $user->notify(new TaskOverdueNotification($tasks)),
                );
            },
        ));

        $this->info("Sent {$sentCount} overdue task summaries using recipient delivery preferences.");

        return self::SUCCESS;
    }
}
