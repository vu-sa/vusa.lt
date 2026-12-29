<?php

namespace App\Console\Commands;

use App\Actions\HasNoCurrentAgendaAssignees;
use App\Models\Meeting;
use App\Models\Task;
use App\Support\MorphMap;
use App\Tasks\Enums\ActionType;
use App\Tasks\Handlers\AgendaCompletionTaskHandler;
use App\Tasks\Handlers\AgendaCreationTaskHandler;
use App\Tasks\Handlers\BaseTaskHandler;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;

#[Description('Cancel open agenda tasks whose assignees have left the meeting institutions')]
#[Signature('tasks:cancel-ownerless {--dry-run : Show which tasks would be cancelled}')]
class CancelOwnerlessTasks extends Command
{
    public function handle(AgendaCreationTaskHandler $creation, AgendaCompletionTaskHandler $completion): int
    {
        $dryRun = (bool) $this->option('dry-run');
        if ($dryRun) {
            $this->warn('DRY RUN - nothing will be changed or sent');
        }

        $tasks = Task::query()
            ->where('taskable_type', MorphMap::alias(Meeting::class))
            ->whereIn('action_type', Task::AGENDA_ACTION_TYPES)
            ->whereNull('completed_at')
            ->whereNull('cancelled_at')
            ->with(['users:id', 'taskable' => fn (MorphTo $taskable) => $taskable->morphWith([
                Meeting::class => ['institutions' => fn (BelongsToMany $institutions) => $institutions->getQuery()->withoutGlobalScope(SoftDeletingScope::class)],
            ])]);

        $progress = $dryRun || $this->output->isVerbose() ? null : $this->output->createProgressBar($tasks->count());
        $progress?->start();
        $memo = collect();
        $cancelled = 0;

        $tasks->chunkById(200, function ($batch) use ($progress, $memo, $dryRun, $creation, $completion, &$cancelled): void {
            HasNoCurrentAgendaAssignees::loadEligible($batch->pluck('taskable')->whereInstanceOf(Meeting::class)
                ->flatMap(fn (Meeting $meeting): array => $meeting->institutions->modelKeys()), $memo);

            foreach ($batch as $task) {
                $progress?->advance();
                if (! HasNoCurrentAgendaAssignees::execute($task, $memo)) {
                    continue;
                }

                $handler = $task->action_type === ActionType::AgendaCreation ? $creation : $completion;
                if (! $dryRun && ! $this->cancelIfOpen($task, $handler)) {
                    continue;
                }

                $cancelled++;
                $action = $dryRun ? 'Would cancel' : 'Cancelled';
                $this->line("    {$action}: {$task->name} (task {$task->id})", verbosity: $dryRun ? null : 'v');
            }
        });

        $progress?->finish();
        $this->newLine();
        $summary = $dryRun ? 'Ownerless agenda tasks to cancel' : 'Ownerless agenda tasks cancelled';
        $this->info("{$summary}: {$cancelled}");

        return self::SUCCESS;
    }

    private function cancelIfOpen(Task $task, BaseTaskHandler $handler): bool
    {
        return DB::transaction(function () use ($task, $handler): bool {
            $openTask = Task::query()
                ->whereKey($task->getKey())
                ->whereNull('completed_at')
                ->whereNull('cancelled_at')
                ->lockForUpdate()
                ->first();

            if ($openTask === null) {
                return false;
            }

            $handler->cancel($openTask);

            return true;
        });
    }
}
