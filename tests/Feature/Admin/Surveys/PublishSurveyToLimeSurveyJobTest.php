<?php

use App\Enums\SurveyQuestionType;
use App\Enums\SurveyStatus;
use App\Jobs\PublishSurveyToLimeSurveyJob;
use App\Jobs\SyncSurveyStatsJob;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Services\LimeSurvey\LimeSurveyException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

pest()->use(RefreshDatabase::class);

/** Answers the RPC calls like LimeSurvey 7.12 does, and remembers the surveys it was given. */
class FakeLimeSurvey
{
    /** @var array<int, array<string, mixed>> */
    public array $surveys = [];

    /** @var array<string, int> */
    public array $calls = [];

    /** @var list<string> Methods that apply their change and then fail to answer, once. */
    public array $dropAnswer = [];

    public bool $loseAnswers = false;

    public ?string $importMismatch = null;

    public bool $omitListedQuestionRelevance = false;

    public function handle(Request $request): mixed
    {
        $method = $request->data()['method'];
        $params = $request->data()['params'];
        $this->calls[$method] = ($this->calls[$method] ?? 0) + 1;

        $result = $this->{$method}(...array_slice($params, $method === 'get_session_key' ? 0 : 1));

        if (in_array($method, $this->dropAnswer, true)) {
            $this->dropAnswer = array_values(array_diff($this->dropAnswer, [$method]));

            return Http::response(null, 504);
        }

        return Http::response(['id' => 1, 'result' => $result, 'error' => null]);
    }

    private function get_session_key(): string
    {
        return 'session';
    }

    private function get_survey_properties(int $id, array $properties): array
    {
        return isset($this->surveys[$id])
            ? array_intersect_key($this->surveys[$id]['properties'], array_flip($properties))
            : ['status' => 'Error: Invalid survey ID', 'error_code' => 'ERR_INVALID_SURVEY'];
    }

    private function import_survey(string $document, string $type, ?string $name, int $id): int
    {
        $id = isset($this->surveys[$id]) ? $id + 1 : $id;
        $xml = new SimpleXMLElement(base64_decode($document));
        $groups = [];
        foreach ($xml->groups->rows->row as $row) {
            $groups[] = ['gid' => (int) $row->gid + 10, 'group_order' => (int) $row->group_order, 'grelevance' => (string) $row->grelevance];
        }

        $questions = [];
        $answers = [];

        foreach (['questions', 'subquestions'] as $section) {
            foreach ($xml->{$section}->rows->row ?? [] as $row) {
                $questions[] = ['qid' => (int) $row->qid, 'parent_qid' => (int) $row->parent_qid, 'title' => (string) $row->title, 'type' => (string) $row->type, 'other' => (string) ($row->other ?? 'N') ?: 'N', 'gid' => (int) $row->gid + 10, 'relevance' => (string) $row->relevance, 'mandatory' => (string) $row->mandatory, 'question_order' => (int) $row->question_order];
            }
        }

        foreach ($xml->answers->rows->row ?? [] as $row) {
            $answers[(int) $row->qid][(string) $row->code] = ['answer' => ''];
        }

        $attributes = [];
        foreach ($xml->question_attributes->rows->row ?? [] as $row) {
            $attributes[(int) $row->qid][(string) $row->attribute] = (string) $row->value;
        }

        match ($this->importMismatch) {
            'group order' => [$groups[0]['group_order'], $groups[1]['group_order']] = [$groups[1]['group_order'], $groups[0]['group_order']],
            'group relevance' => $groups[1]['grelevance'] = '0',
            'question relevance' => $questions[0]['relevance'] = '0',
            'question order' => $questions[0]['question_order'] = 99,
            'required' => $questions[0]['mandatory'] = 'Y',
            'attributes' => $attributes = [],
            'other choice' => $questions[0]['other'] = 'Y',
            'matrix statement' => array_pop($questions),
            'question group' => $questions[0]['gid'] = $groups[1]['gid'],
            default => null,
        };

        $this->surveys[$id] = [
            'properties' => [...array_map(strval(...), (array) $xml->surveys->rows->row[0]), 'active' => 'N'],
            'groups' => array_reverse($groups),
            'questions' => $questions,
            'attributes' => $attributes,
            'answers' => $this->loseAnswers ? [] : $answers,
        ];

        return $id;
    }

    private function list_groups(int $id): array
    {
        return $this->surveys[$id]['groups'];
    }

    private function list_questions(int $id): array
    {
        $questions = $this->surveys[$id]['questions'];
        if ($this->omitListedQuestionRelevance) {
            $questions = array_map(fn (array $question): array => array_diff_key($question, ['relevance' => true]), $questions);
        }

        return $questions ?: ['status' => 'No questions found'];
    }

    private function get_question_properties(int $qid, array $properties): array
    {
        foreach ($this->surveys as $survey) {
            foreach ($survey['questions'] as $question) {
                if ($question['qid'] === $qid) {
                    return array_intersect_key([
                        'relevance' => $question['relevance'],
                        'attributes' => $survey['attributes'][$qid] ?? 'No available attributes',
                        'answeroptions' => $survey['answers'][$qid] ?? 'No available answer options',
                    ], array_flip($properties));
                }
            }
        }

        return [];
    }

    private function set_survey_properties(int $id, array $properties): array
    {
        $this->surveys[$id]['properties'] = [...$this->surveys[$id]['properties'], ...$properties];

        return array_map(fn (): bool => true, $properties);
    }

    private function activate_survey(int $id, array $settings): array
    {
        if ($this->surveys[$id]['properties']['active'] === 'Y') {
            return ['status' => 'Error: Survey already active', 'error_code' => 'ERR_SURVEY_ACTIVE'];
        }

        $this->surveys[$id]['properties'] = [...$this->surveys[$id]['properties'], ...$settings, 'active' => 'Y'];

        return ['status' => 'OK'];
    }

    public bool $summaryFails = false;

    private function get_summary(): array
    {
        return $this->summaryFails ? ['status' => 'No permission', 'error_code' => 'ERR_NO_PERMISSION'] : ['completed_responses' => 3, 'incomplete_responses' => 1, 'full_responses' => 4];
    }
}

beforeEach(function (): void {
    Cache::flush();

    config()->set('services.limesurvey', [
        'enabled' => true,
        'url' => 'https://apklausos.test',
        'public_url' => 'https://apklausos.test',
        'username' => 'rpcuser',
        'password' => 'secret',
        'theme' => 'vusa',
    ]);

    $this->limeSurvey = new FakeLimeSurvey;
    Http::fake(fn (Request $request) => $this->limeSurvey->handle($request));

    $this->survey = Survey::factory()->create(['is_anonymous' => true]);
    $this->survey->forceFill(['status' => SurveyStatus::Approved])->save();

    foreach (SurveyQuestionType::cases() as $index => $type) {
        SurveyQuestion::factory()->ofType($type)->create([
            'survey_id' => $this->survey->id, 'title' => "K{$index}", 'order' => $index,
        ]);
    }
});

function runPublishJob(Survey $survey): void
{
    app()->call([new PublishSurveyToLimeSurveyJob($survey), 'handle']);
}

test('publishes an approved survey under the reserved id', function (): void {
    runPublishJob($this->survey);

    $survey = $this->survey->fresh();

    expect($survey->status)->toBe(SurveyStatus::Active)
        ->and($survey->sync_status)->toBe('synced')
        ->and($survey->limesurvey_url)->toBe("https://apklausos.test/index.php/{$survey->limesurvey_survey_id}")
        ->and(array_keys($this->limeSurvey->surveys))->toBe([$survey->limesurvey_survey_id])
        ->and($this->limeSurvey->surveys[$survey->limesurvey_survey_id]['properties'])
        ->toMatchArray(['active' => 'Y', 'anonymized' => 'Y', 'datestamp' => 'N', 'ipaddr' => 'N']);
});

test('a retry finishes without a second survey when an answer was lost', function (string $method): void {
    $this->limeSurvey->dropAnswer = [$method];

    expect(fn () => runPublishJob($this->survey))->toThrow(LimeSurveyException::class);
    runPublishJob($this->survey->fresh());

    expect($this->survey->fresh()->status)->toBe(SurveyStatus::Active)
        ->and($this->limeSurvey->surveys)->toHaveCount(1)
        ->and($this->limeSurvey->calls['import_survey'])->toBe(1);
})->with(['import_survey', 'set_survey_properties', 'activate_survey']);

test('does not activate a survey whose answers were lost on import', function (): void {
    $this->limeSurvey->loseAnswers = true;

    expect(fn () => runPublishJob($this->survey))->toThrow(LimeSurveyException::class, 'do not match');

    expect($this->limeSurvey->calls)->not->toHaveKey('activate_survey')
        ->and($this->survey->fresh()->status)->toBe(SurveyStatus::Approved)
        ->and($this->survey->fresh()->sync_error_message)->toContain('do not match');
});

test('publishes a branching survey when question relevance is returned through question properties', function (): void {
    $this->limeSurvey->omitListedQuestionRelevance = true;
    $first = $this->survey->sections()->sole();
    $second = SurveySection::factory()->for($this->survey)->create();
    $decider = $first->questions()->where('type', SurveyQuestionType::SingleChoice->value)->sole();
    $decider->update(['is_required' => true]);
    $first->update(['decides_by_question_id' => $decider->id, 'branches' => [
        ['code' => 'A1', 'section_id' => null, 'ends' => true],
    ]]);
    $this->survey->questions()->where('title', 'K4')->update(['survey_section_id' => $second->id]);

    runPublishJob($this->survey);

    $survey = $this->survey->fresh();
    expect($survey->status)->toBe(SurveyStatus::Active)
        ->and($this->limeSurvey->surveys[$survey->limesurvey_survey_id]['groups'][0]['grelevance'])->toBe('(!(K2.NAOK == "A1"))');
});

test('stops before activation when LimeSurvey changes the imported flow', function (string $mismatch): void {
    $second = SurveySection::factory()->for($this->survey)->create();
    $this->survey->questions()->where('title', 'K4')->update(['survey_section_id' => $second->id]);
    $this->limeSurvey->importMismatch = $mismatch;

    expect(fn () => runPublishJob($this->survey))->toThrow(LimeSurveyException::class, 'do not match');

    expect($this->limeSurvey->calls)->not->toHaveKey('activate_survey')
        ->and($this->survey->fresh()->status)->toBe(SurveyStatus::Approved);
})->with(['group order', 'group relevance', 'question relevance', 'question group', 'other choice', 'matrix statement', 'question order', 'required', 'attributes']);

test('refuses to publish without contacting LimeSurvey', function (string $case): void {
    match ($case) {
        'not enabled' => config()->set('services.limesurvey.enabled', false),
        'no questions' => $this->survey->questions()->delete(),
        'already ended' => $this->survey->forceFill(['ends_at' => now()->subDay()])->save(),
    };

    runPublishJob($this->survey->fresh());

    expect($this->survey->fresh()->sync_status)->toBe('failed');
    Http::assertNothingSent();
})->with(['not enabled', 'no questions', 'already ended']);

test('only an approved survey is published', function (): void {
    $this->survey->forceFill(['status' => SurveyStatus::Draft])->save();

    runPublishJob($this->survey);

    Http::assertNothingSent();
});

test('never adopts another survey that took the reserved id', function (): void {
    $this->survey->forceFill(['limesurvey_survey_id' => 123456])->save();
    $this->limeSurvey->surveys[123456] = ['properties' => ['active' => 'N', 'admin' => 'kitas'], 'questions' => [], 'answers' => []];

    expect(fn () => runPublishJob($this->survey))->toThrow(LimeSurveyException::class, 'another survey');
    runPublishJob($this->survey->fresh());

    expect($this->survey->fresh()->status)->toBe(SurveyStatus::Active)
        ->and($this->survey->fresh()->limesurvey_survey_id)->not->toBe(123456)
        ->and($this->limeSurvey->surveys[123456]['properties']['active'])->toBe('N');
});

test('a survey that went live before its end date is recorded even when the retry comes later', function (): void {
    $this->limeSurvey->dropAnswer = ['activate_survey'];
    $this->survey->forceFill(['ends_at' => now()->addHour()])->save();

    expect(fn () => runPublishJob($this->survey))->toThrow(LimeSurveyException::class);
    $this->travel(2)->hours();
    runPublishJob($this->survey->fresh());

    expect($this->survey->fresh()->status)->toBe(SurveyStatus::Closed)
        ->and($this->survey->fresh()->sync_status)->toBe('synced');
});

test('a live survey that logs addresses is not accepted as published', function (): void {
    $this->limeSurvey->dropAnswer = ['activate_survey'];
    expect(fn () => runPublishJob($this->survey))->toThrow(LimeSurveyException::class);

    $id = $this->survey->fresh()->limesurvey_survey_id;
    $this->limeSurvey->surveys[$id]['properties']['ipaddr'] = 'Y';

    expect(fn () => runPublishJob($this->survey->fresh()))->toThrow(LimeSurveyException::class, 'privacy settings');
    expect($this->survey->fresh()->status)->toBe(SurveyStatus::Approved);
});

test('an expired survey stays open for syncing until its final count arrives', function (): void {
    runPublishJob($this->survey);
    $survey = $this->survey->fresh();
    $this->limeSurvey->surveys[$survey->limesurvey_survey_id]['properties']['expires'] = now('UTC')->subMinute()->format('Y-m-d H:i:s');
    $this->limeSurvey->summaryFails = true;

    app()->call([new SyncSurveyStatsJob($survey), 'handle']);

    expect($survey->fresh()->status)->toBe(SurveyStatus::Active);
});

test('local and staging apps never reach a real LimeSurvey', function (string $environment): void {
    app()->detectEnvironment(fn (): string => $environment);

    runPublishJob($this->survey);

    Http::assertNothingSent();
})->with(['local', 'staging']);

test('statistics close a survey once it has expired', function (): void {
    runPublishJob($this->survey);
    $survey = $this->survey->fresh();

    app()->call([new SyncSurveyStatsJob($survey), 'handle']);
    expect($survey->fresh()->status)->toBe(SurveyStatus::Active)
        ->and($survey->fresh()->response_stats)->toEqual(['completed' => 3, 'incomplete' => 1, 'total' => 4]);

    $this->limeSurvey->surveys[$survey->limesurvey_survey_id]['properties']['expires'] = now('UTC')->subMinute()->format('Y-m-d H:i:s');

    app()->call([new SyncSurveyStatsJob($survey->fresh()), 'handle']);
    expect($survey->fresh()->status)->toBe(SurveyStatus::Closed);
});

test('statistics do not adopt a different remote survey under the same id', function (): void {
    runPublishJob($this->survey);
    $survey = $this->survey->fresh();
    $this->limeSurvey->surveys[$survey->limesurvey_survey_id]['properties']['admin'] = 'another survey';
    $this->limeSurvey->surveys[$survey->limesurvey_survey_id]['properties']['active'] = 'N';

    app()->call([new SyncSurveyStatsJob($survey), 'handle']);

    expect($survey->fresh()->status)->toBe(SurveyStatus::Active)
        ->and($survey->fresh()->response_stats)->toBe($survey->response_stats);
});
