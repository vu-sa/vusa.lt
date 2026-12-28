<?php

namespace App\Console\Commands;

use App\Actions\ResolveTaskAssignees;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\ReservationResource;
use App\Models\Reservation;
use App\Models\Task;
use App\Models\User;
use App\Services\MeetingCompletionService;
use App\States\ReservationResource\Lent;
use App\States\ReservationResource\Reserved;
use App\Support\Reservations\ReservationItemPeriod;
use App\Tasks\Enums\ActionType;
use App\Tasks\Handlers\AgendaCompletionTaskHandler;
use App\Tasks\Handlers\AgendaCreationTaskHandler;
use App\Tasks\Handlers\ReservationTaskHandler;
use App\Tasks\Synchronizers\InstitutionActivityTaskSynchronizer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Create the automatic tasks the current state calls for, without duplicating open ones.
 *
 * `institution` runs daily: besides creating periodicity gap tasks it completes, cancels or
 * reassigns the open ones and sends "Ar vyko posėdis?" to overdue institutions, so it does send
 * emails. `reservation` and `meeting` are backfills (pickup/return and agenda tasks) for work that
 * is still ahead: long-ended reservations are left alone, and past meetings only get their open
 * agenda task's progress recounted.
 */
#[Description('Create missing automatic tasks; for institutions also reconcile open ones and ask overdue institutions about their activity')]
#[Signature('tasks:repopulate
                            {model? : Model type to repopulate (institution, reservation, meeting)}
                            {--force : Skip the confirmation asked when no model type is given}
                            {--dry-run : Show what would be done without changing anything or sending emails}')]
class RepopulateTasks extends Command
{
    /** @var array{completed: int, cancelled: int, reassigned: int, overdue: int, questions: int|null} */
    private array $outcomes = ['completed' => 0, 'cancelled' => 0, 'reassigned' => 0, 'overdue' => 0, 'questions' => null];

    /**
     * Model alias mapping to handler methods.
     */
    protected array $modelHandlers = [
        'institution' => 'repopulateInstitutionTasks',
        'reservation' => 'repopulateReservationTasks',
        'meeting' => 'repopulateMeetingTasks',
    ];

    public function __construct(
        protected InstitutionActivityTaskSynchronizer $institutionActivity,
        protected ReservationTaskHandler $reservationHandler,
        protected AgendaCreationTaskHandler $agendaCreationHandler,
        protected AgendaCompletionTaskHandler $agendaCompletionHandler,
        protected MeetingCompletionService $completionService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $model = $this->argument('model');
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY RUN - nothing will be changed or sent');
        }

        if ($model && ! isset($this->modelHandlers[$model])) {
            $this->error("Unknown model type: {$model}");
            $this->line('Available types: '.implode(', ', array_keys($this->modelHandlers)));

            return self::FAILURE;
        }

        if (! $model && ! $this->option('force') && ! $this->confirm('Repopulate tasks for all model types?')) {
            $this->info('Operation cancelled.');

            return self::SUCCESS;
        }

        $totalCreated = 0;
        $totalSkipped = 0;

        foreach ($model ? [$model] : array_keys($this->modelHandlers) as $modelType) {
            $this->info("Processing {$modelType} tasks...");

            $result = $this->{$this->modelHandlers[$modelType]}($dryRun);

            $totalCreated += $result['created'];
            $totalSkipped += $result['skipped'];

            $this->line("  Created: {$result['created']}, Skipped: {$result['skipped']}");
        }

        $this->newLine();
        $this->info($dryRun ? 'Summary (dry run):' : 'Summary:');
        $this->table(['Metric', 'Count'], [
            ['Tasks created', $totalCreated],
            ['Tasks already open', $totalSkipped],
            ['Open tasks completed', $this->outcomes['completed']],
            ['Open tasks cancelled', $this->outcomes['cancelled']],
            ['Open tasks reassigned', $this->outcomes['reassigned']],
            ['Overdue institutions', $this->outcomes['overdue']],
            // Most overdue institutions were asked within the month or have nobody to ask.
            ['Questions sent', $this->outcomes['questions'] ?? '–'],
        ]);

        return self::SUCCESS;
    }

    /** @return array{created: int, skipped: int} */
    protected function repopulateInstitutionTasks(bool $dryRun): array
    {
        $result = $this->institutionActivity->synchronize(
            $dryRun,
            // Per-item lines are for -v; a dry run always shows them, since they are its whole point.
            report: fn (string $line) => $this->line('    '.$line, verbosity: $dryRun ? null : 'v'),
            track: function (Collection $institutions): iterable {
                yield from $this->output->createProgressBar($institutions->count())->iterate($institutions);
                $this->newLine();
            },
        );

        foreach (['completed', 'cancelled', 'reassigned', 'overdue'] as $outcome) {
            $this->outcomes[$outcome] += $result[$outcome];
        }
        $this->outcomes['questions'] = $result['questions'];

        return ['created' => $result['created'], 'skipped' => $result['skipped']];
    }

    /**
     * Repopulate pickup and return tasks for active reservations. Stale items are record cleanup,
     * so nobody gets a new task for them.
     *
     * @return array{created: int, skipped: int}
     */
    protected function repopulateReservationTasks(bool $dryRun): array
    {
        $created = 0;
        $skipped = 0;

        // Get ReservationResource pivots in Reserved or Lent state grouped by reservation
        $reservationResources = ReservationResource::query()
            ->with(['reservation.users', 'resource'])
            ->whereIn('state', [Reserved::$name, Lent::$name])
            ->get()
            ->reject(fn (ReservationResource $item): bool => ReservationItemPeriod::isStale($item->end_time))
            ->groupBy('reservation_id');

        foreach ($reservationResources as $resources) {
            $reservation = $resources->first()?->reservation;

            if (! $reservation) {
                continue;
            }

            $reservedResources = $resources->filter(
                fn ($r) => $r->state === Reserved::$name || $r->state instanceof Reserved
            );

            $lentResources = $resources->filter(
                fn ($r) => $r->state === Lent::$name || $r->state instanceof Lent
            );

            // Handle pickup tasks for Reserved resources
            if ($reservedResources->isNotEmpty()) {
                $result = $this->repopulatePickupTask($reservation, $reservedResources, $dryRun);
                $created += $result['created'];
                $skipped += $result['skipped'];
            }

            // Handle return tasks for Lent resources
            if ($lentResources->isNotEmpty()) {
                $result = $this->repopulateReturnTask($reservation, $lentResources, $dryRun);
                $created += $result['created'];
                $skipped += $result['skipped'];
            }
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /**
     * @return array{created: int, skipped: int}
     */
    protected function repopulatePickupTask(Reservation $reservation, $resources, bool $dryRun): array
    {
        $existingTask = $this->reservationHandler->findExistingTask($reservation, ActionType::Pickup);

        if ($existingTask) {
            return ['created' => 0, 'skipped' => 1];
        }

        if ($dryRun) {
            $this->line("    → Would create pickup task for reservation #{$reservation->id}");

            return ['created' => 1, 'skipped' => 0];
        }

        $dueDate = $resources->max('start_time');

        $task = $this->reservationHandler->findOrCreate(
            actionType: ActionType::Pickup,
            name: __('Atsiimti rezervacijos išteklius'),
            model: $reservation,
            users: $reservation->users,
            dueDate: $dueDate?->toDateTimeString(),
        );

        $metadata = $task->metadata ?? ['items_total' => 0, 'items_completed' => 0];
        $metadata['items_total'] = $resources->count();
        $task->metadata = $metadata;
        $task->save();

        $this->line("    ✓ Created pickup task for reservation #{$reservation->id}");

        return ['created' => 1, 'skipped' => 0];
    }

    /**
     * @return array{created: int, skipped: int}
     */
    protected function repopulateReturnTask(Reservation $reservation, $resources, bool $dryRun): array
    {
        $existingTask = $this->reservationHandler->findExistingTask($reservation, ActionType::Return);

        if ($existingTask) {
            return ['created' => 0, 'skipped' => 1];
        }

        if ($dryRun) {
            $this->line("    → Would create return task for reservation #{$reservation->id}");

            return ['created' => 1, 'skipped' => 0];
        }

        // Get latest end time from resources
        $dueDate = $resources->max('end_time');

        $task = $this->reservationHandler->findOrCreate(
            actionType: ActionType::Return,
            name: __('Grąžinti rezervacijos išteklius'),
            model: $reservation,
            users: $reservation->users,
            dueDate: $dueDate?->toDateTimeString(),
        );

        $metadata = $task->metadata ?? ['items_total' => 0, 'items_completed' => 0];
        $metadata['items_total'] = $resources->count();
        $task->metadata = $metadata;
        $task->save();

        $this->line("    ✓ Created return task for reservation #{$reservation->id}");

        return ['created' => 1, 'skipped' => 0];
    }

    /**
     * Repopulate agenda tasks for upcoming meetings, assigned to the people in office at the meeting date.
     *
     * @return array{created: int, skipped: int}
     */
    protected function repopulateMeetingTasks(bool $dryRun): array
    {
        $created = 0;
        $skipped = 0;

        $meetings = Meeting::query()
            ->where('start_time', '>=', now())
            ->withExists(['tasks as has_cancelled_agenda_task' => function (Builder $tasks): void {
                /** @var Builder<Task> $tasks */
                $tasks->cancelledAgenda();
            }])
            ->withExists(['tasks as has_completed_agenda_task' => fn (Builder $tasks) => $tasks
                ->where('action_type', ActionType::AgendaCompletion)->whereNotNull('completed_at')])
            ->with([
                'institutions.tenant',
                'institutions.types',
                'agendaItems.votes',
                'tasks' => fn ($tasks) => $tasks->whereIn('action_type', Task::AGENDA_ACTION_TYPES)
                    ->whereNull('completed_at')->with('users'),
            ])
            ->get();

        foreach ($meetings as $meeting) {
            // Administrators nominated for the term the meeting fell in, else the
            // representatives who were active at its start_time.
            $representatives = ResolveTaskAssignees::forMeeting($meeting);

            if ($representatives->isEmpty()) {
                continue;
            }

            $hasCancelledAgendaTask = (bool) $meeting->getAttribute('has_cancelled_agenda_task');
            $result = $meeting->agendaItems->isEmpty()
                ? $this->repopulateAgendaCreationTask($meeting, $representatives, $hasCancelledAgendaTask, $dryRun)
                : $this->repopulateAgendaCompletionTask($meeting, $representatives, $hasCancelledAgendaTask, $dryRun);

            $created += $result['created'];
            $skipped += $result['skipped'];
        }

        $this->resyncPastAgendaTasks($dryRun);

        return ['created' => $created, 'skipped' => $skipped];
    }

    /** Closes open agenda tasks of past meetings that the current completion rule counts as done. */
    private function resyncPastAgendaTasks(bool $dryRun): void
    {
        $openTask = fn ($tasks) => $tasks->where('action_type', ActionType::AgendaCompletion)->whereNull('completed_at');

        Meeting::query()
            ->where('start_time', '<', now())
            ->whereHas('tasks', $openTask)
            ->with(['institutions.types', 'agendaItems.votes', 'tasks' => fn ($tasks) => $openTask($tasks)->with('users')])
            ->chunkById(100, function (Collection $meetings) use ($dryRun): void {
                foreach ($meetings as $meeting) {
                    $isComplete = $this->completionService->calculate($meeting) === 'complete';

                    if (! $dryRun) {
                        $this->agendaCompletionHandler->updateProgressForMeeting(
                            $meeting,
                            skipDigest: true,
                            agendaItems: $meeting->agendaItems,
                            task: $meeting->tasks->first(),
                        );
                    }

                    if ($isComplete) {
                        $this->outcomes['completed']++;
                        $this->line($dryRun
                            ? "    → Would complete agenda task of past meeting #{$meeting->id}"
                            : "    ✓ Completed agenda task of past meeting #{$meeting->id}");
                    }
                }
            });
    }

    /**
     * @param  Collection<int, User>  $representatives
     * @return array{created: int, skipped: int}
     */
    private function repopulateAgendaCreationTask(
        Meeting $meeting,
        Collection $representatives,
        bool $hasCancelledAgendaTask,
        bool $dryRun,
    ): array {
        $existingTask = $meeting->tasks->firstWhere('action_type', ActionType::AgendaCreation);

        if ($existingTask || $hasCancelledAgendaTask) {
            return ['created' => 0, 'skipped' => 1];
        }

        if ($dryRun) {
            $this->line("    → Would create agenda creation task for meeting #{$meeting->id}");

            return ['created' => 1, 'skipped' => 0];
        }

        $this->agendaCreationHandler->findOrCreate(
            name: __('Sukurti posėdžio darbotvarkės klausimus'),
            meeting: $meeting,
            users: $representatives,
            dueDate: $meeting->start_time->addDays(3)->toDateString(),
        );

        $this->line("    ✓ Created agenda creation task for meeting #{$meeting->id}");

        return ['created' => 1, 'skipped' => 0];
    }

    /**
     * @param  Collection<int, User>  $representatives
     * @return array{created: int, skipped: int}
     */
    private function repopulateAgendaCompletionTask(
        Meeting $meeting,
        Collection $representatives,
        bool $hasCancelledAgendaTask,
        bool $dryRun,
    ): array {
        $existingTask = $meeting->tasks->firstWhere('action_type', ActionType::AgendaCompletion);

        if ($existingTask
            || $hasCancelledAgendaTask
            || $meeting->getAttribute('has_completed_agenda_task')
            || $this->completionService->calculate($meeting) === 'complete') {
            // Resync so tasks written under older completion rules stop showing a stale percentage.
            if ($existingTask && ! $dryRun) {
                $existingTask->update(['due_date' => $meeting->start_time->addDays(7)->toDateString()]);
                $this->agendaCompletionHandler->updateProgressForMeeting(
                    $meeting,
                    skipDigest: true,
                    agendaItems: $meeting->agendaItems,
                    task: $existingTask,
                );
            }

            return ['created' => 0, 'skipped' => 1];
        }

        if ($dryRun) {
            $this->line("    → Would create agenda completion task for meeting #{$meeting->id}");

            return ['created' => 1, 'skipped' => 0];
        }

        $this->agendaCompletionHandler->findOrCreate(
            name: __('Užpildyti darbotvarkės klausimų informaciją'),
            meeting: $meeting,
            users: $representatives,
            dueDate: $meeting->start_time->addDays(7)->toDateString(),
            skipDigest: true,
            agendaItems: $meeting->agendaItems,
        );

        $this->line("    ✓ Created agenda completion task for meeting #{$meeting->id}");

        return ['created' => 1, 'skipped' => 0];
    }
}
