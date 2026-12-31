<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyStatus;
use App\Models\Survey;
use App\Models\User;
use App\Services\ApprovalService;
use App\Support\Surveys\SurveyFlow;
use App\Support\Surveys\SurveyFlowValidation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RequestSurveyApproval
{
    public function __construct(private ApprovalService $approvals) {}

    public function execute(Survey $survey, User $submitter, int $revision): ?string
    {
        return DB::transaction(function () use ($survey, $submitter, $revision): ?string {
            $locked = Survey::query()->lockForUpdate()->findOrFail($survey->id);
            Gate::forUser($submitter)->authorize('requestApproval', $locked);

            if ($locked->content_revision !== $revision) {
                return __('surveys.validation.survey_revision');
            }

            $error = SurveyFlowValidation::check(new SurveyFlow($locked->sections()->with('questions')->get()));
            if ($error !== null) {
                return $error;
            }

            $locked->submitted_by_id = $submitter->id;
            // Super admins can decide but are not notified, so only they may submit with nobody to ask.
            if (! $submitter->isSuperAdmin() && $locked->getApproversForStep(1)->isEmpty()) {
                return __('surveys.flash.no_approver');
            }

            $locked->approvals()->whereNull('reverted_at')->update([
                'reverted_at' => now(),
                'reverted_by_id' => $submitter->id,
            ]);

            $locked->status = SurveyStatus::PendingApproval;
            $locked->submission++;
            $locked->save();

            DB::afterCommit(fn () => $this->approvals->requestApproval($locked));

            return null;
        });
    }
}
