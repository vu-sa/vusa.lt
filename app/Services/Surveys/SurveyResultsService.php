<?php

namespace App\Services\Surveys;

use App\Models\Survey;
use App\Models\User;
use App\Services\LimeSurvey\LimeSurveyClient;
use App\Services\LimeSurvey\LimeSurveyException;
use App\Services\LimeSurvey\LimeSurveyLssBuilder;
use App\Support\Surveys\SurveyFlow;
use App\Support\Surveys\SurveyResults;
use Illuminate\Support\Facades\DB;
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

        if (! $this->matches($flow, $rows)) {
            throw new LimeSurveyException("The export of LimeSurvey survey {$surveyId} does not fit this survey.", LimeSurveyException::CHANGED);
        }

        if (count($rows) < self::minimum($survey)) {
            return null;
        }

        return new SurveyResults($flow, $rows, config('app.key').$survey->id, $survey->is_anonymous);
    }

    /**
     * Every row is checked before any is counted: a doubtful export shows nothing rather than wrong numbers.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function matches(SurveyFlow $flow, array $rows): bool
    {
        $expected = SurveyResults::expectedColumns($flow);
        $allowed = SurveyResults::allowedAnswers($flow);
        $ids = array_column($rows, 'id');

        if (count($ids) !== count($rows) || ! array_all($ids, fn (mixed $id): bool => is_int($id) || (is_string($id) && $id !== '')) || count(array_unique($ids)) !== count($ids)) {
            return false;
        }

        return array_all($rows, function (array $row) use ($expected, $allowed): bool {
            $columns = [];
            foreach ($row as $column => $value) {
                $columns[SurveyResults::column((string) $column)] = $value;
            }

            return filled($row['submitdate'] ?? null)
                && array_all($row, fn (mixed $value): bool => $value === null || is_scalar($value))
                && array_diff($expected, array_map(strval(...), array_keys($columns))) === []
                && array_all($allowed, fn (array $codes, string $column): bool => ($columns[$column] ?? '') === '' || in_array(trim((string) $columns[$column]), $codes, true));
        });
    }

    public static function minimum(Survey $survey): int
    {
        return $survey->is_anonymous ? (int) config('services.limesurvey.minimum_responses') : 1;
    }

    /** Who looked and when, once a day; never what they saw. */
    public function recordView(Survey $survey, User $user): void
    {
        DB::transaction(function () use ($survey, $user): void {
            Survey::query()->lockForUpdate()->findOrFail($survey->id);

            $seenToday = $survey->activitiesAsSubject()
                ->where('event', 'results_viewed')
                ->whereMorphedTo('causer', $user)
                ->where('created_at', '>=', today())
                ->exists();

            if (! $seenToday) {
                activity()->performedOn($survey)->causedBy($user)->event('results_viewed')->log('results_viewed');
            }
        });
    }
}
