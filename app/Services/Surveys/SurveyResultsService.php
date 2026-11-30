<?php

namespace App\Services\Surveys;

use App\Models\Survey;
use App\Models\User;
use App\Services\LimeSurvey\LimeSurveyClient;
use App\Services\LimeSurvey\LimeSurveyException;
use App\Services\LimeSurvey\LimeSurveyLssBuilder;
use App\Support\Surveys\SurveyFlow;
use App\Support\Surveys\SurveyResults;
use Laravel\Telescope\Telescope;

/** Answers are fetched for one request and never stored: no cache, queue, log or database. */
final readonly class SurveyResultsService
{
    public function __construct(private LimeSurveyClient $client) {}

    /**
     * Null while an anonymous survey has too few responses to show any.
     *
     * @throws LimeSurveyException
     */
    public function fetch(Survey $survey): ?SurveyResults
    {
        // Telescope would keep both the export and our own response.
        Telescope::stopRecording();

        $surveyId = (int) $survey->limesurvey_survey_id;
        $remote = $this->client->findSurvey($surveyId, ['admin']);

        if (($remote['admin'] ?? null) !== LimeSurveyLssBuilder::marker($survey)) {
            throw new LimeSurveyException("LimeSurvey survey {$surveyId} is not this survey.", LimeSurveyException::CHANGED);
        }

        $rows = $this->client->exportResponses($surveyId);
        $flow = new SurveyFlow($survey->sections()->with('questions')->get());

        if ($rows !== []) {
            $columns = array_map(SurveyResults::column(...), array_map(strval(...), array_keys($rows[0])));

            if (array_diff(SurveyResults::expectedColumns($flow), $columns) !== []) {
                throw new LimeSurveyException("The questions of LimeSurvey survey {$surveyId} were changed.", LimeSurveyException::CHANGED);
            }
        }

        if (count($rows) < self::minimum($survey)) {
            return null;
        }

        return new SurveyResults($flow, $rows, config('app.key').$survey->id, $survey->is_anonymous);
    }

    public static function minimum(Survey $survey): int
    {
        return $survey->is_anonymous ? (int) config('services.limesurvey.minimum_responses') : 1;
    }

    /** Who looked and when, once a day; never what they saw. */
    public function recordView(Survey $survey, User $user): void
    {
        $seenToday = $survey->activitiesAsSubject()
            ->where('event', 'results_viewed')
            ->whereMorphedTo('causer', $user)
            ->where('created_at', '>=', today())
            ->exists();

        if (! $seenToday) {
            activity()->performedOn($survey)->causedBy($user)->event('results_viewed')->log('results_viewed');
        }
    }
}
