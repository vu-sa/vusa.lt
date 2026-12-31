<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyQuestionType;
use App\Enums\SurveyStatus;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Services\LimeSurvey\LimeSurveyClient;
use App\Services\LimeSurvey\LimeSurveyException;
use App\Services\LimeSurvey\LimeSurveyLssBuilder;
use App\Services\LimeSurvey\LimeSurveyTime;
use App\Support\Surveys\RelevanceCompiler;
use App\Support\Surveys\SurveyFlow;
use Illuminate\Support\Collection;

/**
 * Every step can be repeated: the LimeSurvey id is reserved before the import, so a retry finds
 * what an earlier attempt created. Nothing is ever deleted in LimeSurvey.
 */
class PublishSurvey
{
    private const array PROPERTIES = ['active', 'admin', 'anonymized', 'datestamp', 'ipaddr', 'refurl', 'savetimings'];

    public function __construct(
        private readonly LimeSurveyClient $client,
        private readonly LimeSurveyLssBuilder $builder,
    ) {}

    /**
     * @throws LimeSurveyException
     */
    public function execute(Survey $survey): void
    {
        $survey->loadMissing('sections.questions');
        $surveyId = $this->reserveId($survey);
        $remote = $this->client->findSurvey($surveyId, self::PROPERTIES);

        if ($remote !== null && ($remote['admin'] ?? null) !== LimeSurveyLssBuilder::marker($survey)) {
            $survey->forceFill(['limesurvey_survey_id' => null])->save();

            throw new LimeSurveyException("LimeSurvey id {$surveyId} belongs to another survey. Retry with a new one.", method: 'get_survey_properties');
        }

        $isLive = ($remote['active'] ?? null) === 'Y';

        if (! $isLive && $survey->ends_at?->isPast() === true) {
            throw new LimeSurveyException(__('surveys.publish_errors.already_ended'), method: 'activate_survey');
        }

        if ($remote === null) {
            $surveyId = $this->import($survey, $surveyId);
        }

        $this->verifyQuestions($survey, $surveyId);

        if (! $isLive) {
            $this->activate($survey, $surveyId);
        }

        $this->verifyLive($survey, $surveyId);

        $survey->forceFill([
            'status' => $survey->ends_at?->isPast() === true ? SurveyStatus::Closed : SurveyStatus::Active,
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

        // Conditional, so a second worker keeps the id the first one reserved.
        Survey::query()->whereKey($survey->id)->whereNull('limesurvey_survey_id')->update(['limesurvey_survey_id' => $surveyId]);
        $survey->refresh();

        return (int) $survey->limesurvey_survey_id;
    }

    /** LimeSurvey imports under another id when the reserved one was taken meanwhile; that copy is ours. */
    private function import(Survey $survey, int $surveyId): int
    {
        $imported = $this->client->importSurvey($this->builder->build($survey), $surveyId);

        if ($imported !== $surveyId) {
            $survey->forceFill(['limesurvey_survey_id' => $imported])->save();
        }

        return $imported;
    }

    private function verifyQuestions(Survey $survey, int $surveyId): void
    {
        $flow = new SurveyFlow($survey->sections);
        $relevance = (new RelevanceCompiler($flow))->compile();
        $groups = collect($this->client->listGroups($surveyId))->sortBy('group_order')->values();

        if (! $this->groupsMatchStructure($groups, count($flow->sections))) {
            $this->sectionMismatch($surveyId);
        }

        $remote = collect($this->client->listQuestions($surveyId));
        $parents = $remote->filter(fn (array $row): bool => (string) ($row['parent_qid'] ?? '') === '0');
        $byCode = $parents->keyBy('title');

        if ($parents->count() !== count($flow->questions)) {
            $this->questionMismatch($surveyId);
        }

        foreach (array_values($flow->sections) as $position => $section) {
            $this->verifySection($surveyId, $section, $groups[$position], $relevance, $parents, $byCode, $remote);
        }
    }

    /** @param Collection<int, array<string, mixed>> $groups */
    private function groupsMatchStructure(Collection $groups, int $expectedCount): bool
    {
        $groupIds = $groups->pluck('gid');
        $orders = $groups->pluck('group_order');

        return $groups->count() === $expectedCount
            && ! $groupIds->containsStrict(null)
            && ! $orders->containsStrict(null)
            && $groupIds->unique()->count() === $groups->count()
            && $orders->unique()->count() === $groups->count();
    }

    /**
     * @param  array<string, mixed>  $group
     * @param  array{sections: array<string, string>, questions: array<string, string>}  $relevance
     * @param  Collection<int, array<string, mixed>>  $parents
     * @param  Collection<string, array<string, mixed>>  $byCode
     * @param  Collection<int, array<string, mixed>>  $remote
     */
    private function verifySection(
        int $surveyId,
        SurveySection $section,
        array $group,
        array $relevance,
        Collection $parents,
        Collection $byCode,
        Collection $remote,
    ): void {
        if ((string) ($group['grelevance'] ?? '') !== $relevance['sections'][$section->id]) {
            $this->sectionMismatch($surveyId);
        }

        $remoteOrder = $parents->filter(fn (array $row): bool => (string) ($row['gid'] ?? '') === (string) $group['gid'])
            ->sortBy(fn (array $row): int => (int) ($row['question_order'] ?? 0))->pluck('title')->all();
        if ($remoteOrder !== $section->questions->pluck('title')->all()) {
            $this->questionMismatch($surveyId);
        }

        foreach ($section->questions as $question) {
            $this->verifyQuestion($surveyId, $question, $byCode->get($question->title), (string) $group['gid'], $relevance['questions'][$question->id], $remote);
        }
    }

    /**
     * @param  array<string, mixed>|null  $row
     * @param  Collection<int, array<string, mixed>>  $remote
     */
    private function verifyQuestion(
        int $surveyId,
        SurveyQuestion $question,
        ?array $row,
        string $groupId,
        string $expectedRelevance,
        Collection $remote,
    ): void {
        if ($row === null || ! isset($row['qid'])) {
            $this->questionMismatch($surveyId);
        }

        $qid = (int) $row['qid'];
        $matchesBasics = ($row['type'] ?? null) === $question->type->limeSurveyType()
            && ($row['other'] ?? 'N') === ($question->has_other ? 'Y' : 'N')
            && (string) ($row['gid'] ?? '') === $groupId
            && ($row['mandatory'] ?? null) === ($question->is_required ? 'Y' : 'N');

        if (! $matchesBasics) {
            $this->questionMismatch($surveyId);
        }

        $expectedAttributes = LimeSurveyLssBuilder::attributes($question);
        $properties = array_keys(array_filter([
            'relevance' => ! isset($row['relevance']),
            'attributes' => $expectedAttributes !== [],
            'answeroptions' => $question->type->hasAnswerOptions(),
        ]));
        $details = $this->client->questionProperties($qid, $properties);
        $answers = $details['answeroptions'] ?? [];
        $subquestions = $remote->where('parent_qid', $row['qid'])->pluck('title')->all();

        if ((string) ($row['relevance'] ?? $details['relevance'] ?? '') !== $expectedRelevance
            || ! $this->attributesMatch($expectedAttributes, $details['attributes'] ?? null)
            || ! $this->optionsMatch($question, is_array($answers) ? array_keys($answers) : [], $subquestions)) {
            $this->questionMismatch($surveyId);
        }
    }

    private function attributesMatch(array $expected, mixed $actual): bool
    {
        return $expected === [] || (is_array($actual) && array_intersect_key($actual, $expected) == $expected);
    }

    private function optionsMatch(SurveyQuestion $question, array $answers, array $subquestions): bool
    {
        $options = array_column($question->normalizedOptions(), 'code');
        $isMultiple = $question->type === SurveyQuestionType::MultipleChoice;

        return $this->sameCodes($isMultiple ? $options : array_column($question->normalizedRows(), 'code'), $subquestions)
            && $this->sameCodes($isMultiple ? [] : $options, $answers);
    }

    private function sameCodes(array $expected, array $actual): bool
    {
        return collect($expected)->map(strval(...))->sort()->values()->all() === collect($actual)->map(strval(...))->sort()->values()->all();
    }

    private function sectionMismatch(int $surveyId): never
    {
        throw new LimeSurveyException("The sections of LimeSurvey survey {$surveyId} do not match. Check it in LimeSurvey before retrying.", method: 'list_groups');
    }

    private function questionMismatch(int $surveyId): never
    {
        throw new LimeSurveyException("The questions of LimeSurvey survey {$surveyId} do not match. Check it in LimeSurvey before retrying.", method: 'list_questions');
    }

    private function activate(Survey $survey, int $surveyId): void
    {
        $privacy = $this->privacy($survey);

        $this->client->setSurveyProperties($surveyId, array_filter([
            ...$privacy,
            'listpublic' => $survey->is_listed ? 'Y' : 'N',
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

        if (array_diff_assoc($this->privacy($survey), array_map(strval(...), $remote)) !== []) {
            throw new LimeSurveyException("LimeSurvey survey {$surveyId} is live with different privacy settings. Stop it in LimeSurvey.", method: 'activate_survey');
        }
    }

    /** @return array{anonymized: string, datestamp: string, ipaddr: string, refurl: string, savetimings: string} */
    private function privacy(Survey $survey): array
    {
        return [
            'anonymized' => $survey->is_anonymous ? 'Y' : 'N',
            'datestamp' => $survey->is_anonymous ? 'N' : 'Y',
            'ipaddr' => 'N',
            'refurl' => 'N',
            'savetimings' => 'N',
        ];
    }
}
