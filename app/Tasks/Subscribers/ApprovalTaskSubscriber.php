<?php

namespace App\Tasks\Subscribers;

use App\Contracts\Approvable;
use App\Enums\SurveyStatus;
use App\Events\ApprovalDecisionMade;
use App\Events\ApprovalRequested;
use App\Models\Pivots\ReservationResource;
use App\Models\Survey;
use App\Tasks\DTOs\CreateTaskData;
use App\Tasks\Enums\ActionType;
use App\Tasks\Handlers\ApprovalTaskHandler;
use App\Tasks\Synchronizers\ReservationReviewTaskSynchronizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\DB;

class ApprovalTaskSubscriber
{
    public function __construct(
        protected ApprovalTaskHandler $approvalHandler,
    ) {}

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(
            ApprovalRequested::class,
            [self::class, 'handleApprovalRequested']
        );

        $events->listen(
            ApprovalDecisionMade::class,
            [self::class, 'handleApprovalDecisionMade']
        );
    }

    public function handleApprovalRequested(ApprovalRequested $event): void
    {
        $approvable = $event->approvable;
        $step = $event->step;

        if ($approvable instanceof ReservationResource) {
            app(ReservationReviewTaskSynchronizer::class)->requested($approvable, $step);

            return;
        }

        if ($approvable instanceof Survey) {
            DB::transaction(function () use ($approvable, $step): void {
                $survey = Survey::query()->lockForUpdate()->find($approvable->id);

                if ($survey?->status === SurveyStatus::PendingApproval
                    && ! $survey->tasks()->where('action_type', ActionType::Approval)->whereNull('completed_at')->exists()) {
                    $this->createReviewTask($survey, $step);
                }
            });

            return;
        }

        $this->createReviewTask($approvable, $step);
    }

    private function createReviewTask(Approvable&Model $approvable, int $step): void
    {
        $approvers = $approvable->getApproversForStep($step);

        if ($approvers->isEmpty()) {
            return;
        }

        $taskable = $this->getTaskableModel($approvable);
        $displayName = $approvable->getApprovalDisplayName();
        $dueDate = $this->getDueDate($approvable, $step);

        $data = CreateTaskData::approval(
            name: __('Patvirtinti arba atmesti').': '.$displayName,
            taskable: $taskable,
            users: $approvers,
            dueDate: $dueDate,
        );

        $this->approvalHandler->create($data);
    }

    public function handleApprovalDecisionMade(ApprovalDecisionMade $event): void
    {
        $approvable = $event->approvable;
        $reason = __('Approval decision was made');
        $decider = $event->approval->user;

        if ($approvable instanceof ReservationResource) {
            app(ReservationReviewTaskSynchronizer::class)->decided($approvable, $event->approval->step, $event->approval->decision, $decider);

            return;
        }

        $this->approvalHandler->completeForModel($approvable, $reason, $decider);

        // ReservationResource tasks are attached to the parent Reservation.
        if (method_exists($approvable, 'reservation')) {
            $reservation = $approvable->reservation()->first();

            if ($reservation) {
                $this->approvalHandler->completeForModel($reservation, $reason, $decider);
            }
        }
    }

    /**
     * @param  Model&Approvable  $approvable
     */
    protected function getTaskableModel($approvable)
    {
        if (method_exists($approvable, 'reservation')) {
            return $approvable->reservation()->first();
        }

        return $approvable;
    }

    protected function getDueDate($approvable, int $step): ?string
    {
        $flow = $approvable->getApprovalFlow();

        if (! $flow) {
            return null;
        }

        $deadlineDays = $flow->getDeadlineDaysForStep($step);

        if (! $deadlineDays) {
            return null;
        }

        return now()->addDays($deadlineDays)->toDateString();
    }
}
