<?php

namespace App\Tasks\Synchronizers;

use App\Enums\SurveyStatus;
use App\Models\Survey;
use App\Tasks\DTOs\CreateTaskData;
use App\Tasks\Enums\ActionType;
use App\Tasks\Handlers\ApprovalTaskHandler;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

class SurveyReviewTaskSynchronizer
{
    public function __construct(private readonly ApprovalTaskHandler $handler) {}

    /** @return bool whether every survey was reconciled */
    public function reconcileAll(): bool
    {
        $succeeded = true;

        Survey::query()
            ->select('id')
            ->where(fn (Builder $query) => $query
                ->where('status', SurveyStatus::PendingApproval)
                ->orWhereHas('tasks', fn (Builder $tasks) => $tasks->where('action_type', ActionType::Approval)->whereNull('completed_at')))
            ->eachById(function (Survey $survey) use (&$succeeded): void {
                try {
                    $this->reconcile($survey);
                } catch (Throwable $exception) {
                    report($exception);
                    $succeeded = false;
                }
            }, 100);

        return $succeeded;
    }

    public function reconcile(Survey $survey): void
    {
        DB::transaction(function () use ($survey): void {
            $locked = Survey::query()->lockForUpdate()->find($survey->id);
            $tasks = $locked?->tasks()->where('action_type', ActionType::Approval)->whereNull('completed_at')->get() ?? collect();

            if ($locked?->status !== SurveyStatus::PendingApproval) {
                foreach ($tasks as $task) {
                    $this->handler->cancel($task);
                }

                return;
            }

            $approvers = $locked->getApproversForStep(1);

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
