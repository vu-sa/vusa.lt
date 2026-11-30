<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyQuestionType;
use App\Enums\SurveyStatus;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Services\LimeSurvey\LimeSurveyClient;
use App\Services\LimeSurvey\LimeSurveyException;
use App\Services\LimeSurvey\LimeSurveyLssBuilder;
use App\Services\LimeSurvey\LimeSurveyTime;

/**
 * Every step can be repeated: the LimeSurvey id is reserved before the import, so a retry finds
 * what an earlier attempt created. Nothing is ever deleted in LimeSurvey.
 */
class PublishSurvey
{
    private const array PROPERTIES = ['active', 'anonymized', 'startdate', 'expires'];

    public function __construct(
        private readonly LimeSurveyClient $client,
        private readonly LimeSurveyLssBuilder $builder,
    ) {}

    /**
     * @throws LimeSurveyException
     */
    public function execute(Survey $survey): void
    {
        $survey->loadMissing('questions');
        $surveyId = $this->reserveId($survey);
        $remote = $this->client->findSurvey($surveyId, self::PROPERTIES);

        if ($remote === null) {
            $this->import($survey, $surveyId);
            $remote = ['active' => 'N'];
        }

        $this->verifyQuestions($survey, $surveyId);

        if (($remote['active'] ?? null) !== 'Y') {
            $this->activate($survey, $surveyId);
        }

        $this->verifyLive($survey, $surveyId);

        $survey->forceFill([
            'status' => SurveyStatus::Active,
            'sync_status' => 'synced',
            'sync_error_message' => null,
            'limesurvey_url' => $this->client->participationUrl($surveyId),
        ])->save();
    }

    private function reserveId(Survey $survey): int
    {
        if ($survey->limesurvey_survey_id !== null) {
            return $survey->limesurvey_survey_id;
        }

        do {
            $surveyId = random_int(100000, 999999);
        } while (
            Survey::query()->withTrashed()->where('limesurvey_survey_id', $surveyId)->exists()
            || $this->client->findSurvey($surveyId, ['active']) !== null
        );

        $survey->forceFill(['limesurvey_survey_id' => $surveyId])->save();

        return $surveyId;
    }

    private function import(Survey $survey, int $surveyId): void
    {
        $imported = $this->client->importSurvey($this->builder->build($survey), $surveyId);

        if ($imported !== $surveyId) {
            throw new LimeSurveyException("LimeSurvey imported the survey as {$imported} instead of {$surveyId}.", method: 'import_survey');
        }
    }

    /** The importer drops or renames what it dislikes and still reports success. */
    private function verifyQuestions(Survey $survey, int $surveyId): void
    {
        $remote = collect($this->client->listQuestions($surveyId));
        $parents = $remote->filter(fn (array $row): bool => (int) $row['parent_qid'] === 0)->keyBy('title');

        $matches = $parents->count() === $survey->questions->count()
            && $survey->questions->every(function (SurveyQuestion $question) use ($parents, $remote): bool {
                $row = $parents->get($question->title);

                if ($row === null || $row['type'] !== $question->type->value) {
                    return false;
                }

                $expected = array_column($question->normalizedOptions(), 'code');

                $actual = match ($question->type) {
                    SurveyQuestionType::MultipleChoice => $remote->where('parent_qid', $row['qid'])->pluck('title')->all(),
                    SurveyQuestionType::List => $this->client->answerCodes((int) $row['qid']),
                    default => [],
                };

                return collect($expected)->sort()->values()->all() === collect($actual)->map(strval(...))->sort()->values()->all();
            });

        if (! $matches) {
            throw new LimeSurveyException("The questions of LimeSurvey survey {$surveyId} do not match. Check it in LimeSurvey before retrying.", method: 'list_questions');
        }
    }

    private function activate(Survey $survey, int $surveyId): void
    {
        $privacy = [
            'anonymized' => $survey->is_anonymous ? 'Y' : 'N',
            'datestamp' => $survey->is_anonymous ? 'N' : 'Y',
            'ipaddr' => 'N',
            'refurl' => 'N',
            'savetimings' => 'N',
        ];

        $this->client->setSurveyProperties($surveyId, array_filter([
            ...$privacy,
            'startdate' => LimeSurveyTime::format($survey->starts_at),
            'expires' => LimeSurveyTime::format($survey->ends_at),
        ]));

        try {
            $this->client->activateSurvey($surveyId, $privacy);
        } catch (LimeSurveyException $exception) {
            if ($exception->errorCode !== LimeSurveyException::SURVEY_ACTIVE) {
                throw $exception;
            }
        }
    }

    private function verifyLive(Survey $survey, int $surveyId): void
    {
        $remote = $this->client->findSurvey($surveyId, self::PROPERTIES);

        if (($remote['active'] ?? null) !== 'Y') {
            throw new LimeSurveyException("LimeSurvey survey {$surveyId} did not become active.", method: 'activate_survey');
        }

        if (($remote['anonymized'] ?? null) !== ($survey->is_anonymous ? 'Y' : 'N')) {
            throw new LimeSurveyException("LimeSurvey survey {$surveyId} is live with a different anonymity setting. Stop it in LimeSurvey.", method: 'activate_survey');
        }
    }
}
