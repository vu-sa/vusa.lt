<?php

namespace App\Jobs;

use App\Enums\SurveyStatus;
use App\Models\Survey;
use App\Services\LimeSurvey\LimeSurveyClient;
use App\Services\LimeSurvey\LimeSurveyException;
use App\Services\LimeSurvey\LimeSurveyTime;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Counts only; the answers stay in LimeSurvey. A failed read keeps the last known numbers. */
class SyncSurveyStatsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 90;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Survey $survey) {}

    public function handle(LimeSurveyClient $client): void
    {
        $surveyId = $this->survey->limesurvey_survey_id;

        if ($surveyId === null || ! $client->isConfigured() || ! $this->survey->isPublished()) {
            return;
        }

        try {
            $remote = $client->findSurvey($surveyId, ['active', 'expires']);
        } catch (LimeSurveyException) {
            return;
        }

        $attributes = [];
        $summary = $client->getSummary($surveyId);

        if ($summary !== null) {
            $attributes = ['response_stats' => $summary, 'stats_synced_at' => now()];
        }

        // LimeSurvey decides whether answers are accepted; an expired survey stays "active" there.
        $open = ($remote['active'] ?? null) === 'Y' && LimeSurveyTime::parse($remote['expires'] ?? null)?->isPast() !== true;
        $attributes['status'] = $open ? SurveyStatus::Active : SurveyStatus::Closed;

        $this->survey->forceFill($attributes)->save();
    }
}
