<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyStatus;
use App\Models\Survey;
use App\Models\User;
use App\Services\ApprovalService;
use App\Support\Surveys\RelevanceCompiler;
use App\Support\Surveys\SurveyFlow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use LengthException;

class RequestSurveyApproval
{
    public function __construct(private ApprovalService $approvals) {}

    public function execute(Survey $survey, User $submitter): ?string
    {
        return DB::transaction(function () use ($survey, $submitter): ?string {
            $locked = Survey::query()->lockForUpdate()->findOrFail($survey->id);
            Gate::forUser($submitter)->authorize('requestApproval', $locked);

            $error = $this->validateFlow($locked);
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

    private function validateFlow(Survey $survey): ?string
    {
        $flow = new SurveyFlow($survey->sections()->with('questions')->get());
        $reachable = array_fill_keys($flow->reachableSections(), true);
        $empty = [];
        $unreachable = [];

        foreach ($flow->sections as $id => $section) {
            $title = $section->getTranslation('title', app()->getLocale()) ?: $section->getTranslation('title', 'lt', false);

            if ($section->questions->isEmpty()) {
                $empty[] = $title;
            }

            if (! isset($reachable[$id])) {
                $unreachable[] = $title;
            }
        }

        $errors = array_filter([
            $empty === [] ? null : __('surveys.flash.empty_sections', ['sections' => implode(', ', $empty)]),
            $unreachable === [] ? null : __('surveys.flash.unreachable_sections', ['sections' => implode(', ', $unreachable)]),
        ]);

        if ($errors !== []) {
            return implode(' ', $errors);
        }

        try {
            (new RelevanceCompiler($flow))->compile();
        } catch (LengthException) {
            return __('surveys.flash.relevance_too_long');
        }

        return null;
    }
}
