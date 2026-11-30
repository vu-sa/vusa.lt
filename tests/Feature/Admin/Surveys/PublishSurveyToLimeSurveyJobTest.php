<?php

use App\Enums\SurveyQuestionType;
use App\Enums\SurveyStatus;
use App\Jobs\PublishSurveyToLimeSurveyJob;
use App\Jobs\SyncSurveyStatsJob;
use App\Models\Survey;
use App\Models\SurveyQuestion;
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
        $questions = [];
        $answers = [];

        foreach (['questions', 'subquestions'] as $section) {
            foreach ($xml->{$section}->rows->row ?? [] as $row) {
                $questions[] = ['qid' => (int) $row->qid, 'parent_qid' => (int) $row->parent_qid, 'title' => (string) $row->title, 'type' => (string) $row->type];
            }
        }

        foreach ($xml->answers->rows->row ?? [] as $row) {
            $answers[(int) $row->qid][(string) $row->code] = ['answer' => ''];
        }

        $this->surveys[$id] = [
            'properties' => [...array_map(strval(...), (array) $xml->surveys->rows->row[0]), 'active' => 'N'],
            'questions' => $questions,
            'answers' => $this->loseAnswers ? [] : $answers,
        ];

        return $id;
    }

    private function list_questions(int $id): array
    {
        return $this->surveys[$id]['questions'] ?: ['status' => 'No questions found'];
    }

    private function get_question_properties(int $qid): array
    {
        foreach ($this->surveys as $survey) {
            if (isset($survey['answers'][$qid])) {
                return ['answeroptions' => $survey['answers'][$qid]];
            }
        }

        return ['answeroptions' => 'No available answer options'];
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
            'survey_id' => $this->survey->id, 'title' => "Q{$index}", 'order' => $index,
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
