<?php

namespace App\Tasks\Synchronizers;

use App\Enums\SurveyStatus;
use App\Models\Survey;
use App\Tasks\DTOs\CreateTaskData;
use App\Tasks\Enums\ActionType;
use App\Tasks\Handlers\ApprovalTaskHandler;
use Illuminate\Support\Facades\DB;

class SurveyReviewTaskSynchronizer
{
    public function __construct(private readonly ApprovalTaskHandler $handler) {}

    public function reconcileAll(): void
    {
        Survey::query()->select('id')->where('status', SurveyStatus::PendingApproval)
            ->eachById(fn (Survey $survey) => $this->reconcile($survey), 100);
    }

    public function reconcile(Survey $survey): void
    {
        DB::transaction(function () use ($survey): void {
            $locked = Survey::query()->lockForUpdate()->find($survey->id);

            if ($locked?->status !== SurveyStatus::PendingApproval) {
                return;
            }

            $approvers = $locked->getApproversForStep(1);
            $tasks = $locked->tasks()->where('action_type', ActionType::Approval)->whereNull('completed_at')->get();

            if ($tasks->isEmpty() && $approvers->isEmpty()) {
                return;
            }

            if ($tasks->isEmpty()) {
                $this->handler->create(CreateTaskData::approval(
                    name: __('Patvirtinti arba atmesti').': '.$locked->getApprovalDisplayName(),
                    taskable: $locked,
                    users: $approvers,
                ));

                return;
            }

            $approverIds = $approvers->pluck('id');
            foreach ($tasks as $task) {
                $task->users()->sync($approverIds);
            }
        });
    }
}
