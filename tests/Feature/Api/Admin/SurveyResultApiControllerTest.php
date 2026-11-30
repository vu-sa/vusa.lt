<?php

use App\Enums\ResponsibilityPurpose;
use App\Enums\SurveyQuestionType;
use App\Models\Activity;
use App\Models\Role;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LimeSurvey\LimeSurveyLssBuilder;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('services.limesurvey', [
        'enabled' => true, 'url' => 'https://apklausos.test', 'public_url' => null,
        'username' => 'rpcuser', 'password' => 'secret', 'theme' => 'vusa', 'minimum_responses' => 5,
    ]);

    $this->tenant = Tenant::query()->firstOrFail();
    $this->admin = makeSurveyResultUser($this->tenant, 'surveys.read.padalinys', 'surveys.update.padalinys');
    $this->survey = Survey::factory()->for($this->tenant)->published()->create(['is_anonymous' => true]);
    $this->survey->forceFill(['limesurvey_survey_id' => 123456])->save();
    SurveyQuestion::factory()->for($this->survey)->create(['title' => 'K1']);

    $this->remoteMarker = LimeSurveyLssBuilder::marker($this->survey);
    $this->rows = array_map(fn (int $number): array => ['id' => $number, 'submitdate' => '1980-01-01 00:00:00', 'K1' => "Slaptas atsakymas {$number}"], range(1, 6));
    $this->exportStatus = 200;

    Http::fake(fn (Request $request) => match ($request->data()['method']) {
        'get_session_key' => Http::response(['result' => 'session', 'error' => null]),
        'get_survey_properties' => Http::response(['result' => ['admin' => $this->remoteMarker], 'error' => null]),
        'export_responses' => Http::response(['result' => base64_encode(json_encode(['responses' => $this->rows])), 'error' => null], $this->exportStatus),
    });
});

function makeSurveyResultUser(Tenant $tenant, string ...$permissions): User
{
    $user = makeUser($tenant);
    $role = Role::firstOrCreate(['name' => 'Survey '.implode(' ', $permissions), 'guard_name' => 'web']);
    $role->syncPermissions($permissions);
    $user->current_duties()->firstOrFail()->assignRole($role);

    return $user;
}

function surveyResultsOf(User $user, Survey $survey)
{
    return asUser($user)->getJson(route('api.v1.admin.surveys.results.index', $survey));
}

test('editors of the padalinys see results that nothing may cache', function (): void {
    surveyResultsOf($this->admin, $this->survey)
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('data.completed', 6)
        ->assertJsonPath('data.sections.0.questions.0.answered', 6);

    asUser($this->admin)->getJson(route('api.v1.admin.surveys.results.show', [$this->survey, 2]))
        ->assertOk()
        ->assertJsonPath('data.position', 2)
        ->assertJsonMissingPath('data.id');

    asUser($this->admin)->getJson(route('api.v1.admin.surveys.results.show', [$this->survey, 7]))->assertNotFound();
});

test('an author sees results only while they can still see the survey', function (): void {
    $author = makeUser($this->tenant);
    $this->survey->createdBy()->associate($author)->save();

    surveyResultsOf($author, $this->survey)->assertForbidden();

    $reader = makeSurveyResultUser($this->tenant, 'surveys.read.padalinys');
    surveyResultsOf($reader, $this->survey)->assertForbidden();
    $this->survey->createdBy()->associate($reader)->save();
    surveyResultsOf($reader, $this->survey->fresh())->assertOk();
});

test('readers, other units and members without access do not see results', function (): void {
    $reader = makeSurveyResultUser($this->tenant, 'surveys.read.padalinys');
    $other = makeSurveyResultUser(Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail(), 'surveys.read.padalinys', 'surveys.update.padalinys');

    foreach ([$reader, $other, makeUser($this->tenant)] as $user) {
        surveyResultsOf($user, $this->survey)->assertForbidden();
        asUser($user)->getJson(route('api.v1.admin.surveys.results.show', [$this->survey, 1]))->assertForbidden();
    }

    Http::assertNothingSent();
});

test('a super admin sees results of a published survey only', function (): void {
    $superAdmin = makeAdminUser($this->tenant);

    surveyResultsOf($superAdmin, $this->survey)->assertOk();
    surveyResultsOf($superAdmin, Survey::factory()->for($this->tenant)->create())->assertForbidden();
});

test('an approver does not see results', function (): void {
    $approver = makeUser($this->tenant);
    grantPurpose($approver->current_duties()->firstOrFail(), ResponsibilityPurpose::SurveyApproval);

    surveyResultsOf($approver, $this->survey)->assertForbidden();
});

test('an anonymous survey with too few responses shows none', function (): void {
    $this->rows = array_slice($this->rows, 0, 4);

    $response = surveyResultsOf($this->admin, $this->survey)->assertOk();
    $response->assertJsonPath('data.is_available', false)->assertJsonPath('data.minimum', 5)->assertJsonMissingPath('data.sections');
    expect($response->getContent())->not->toContain('Slaptas');

    asUser($this->admin)->getJson(route('api.v1.admin.surveys.results.show', [$this->survey, 1]))
        ->assertJsonPath('data.is_available', false)->assertJsonMissingPath('data.sections');
    expect(Activity::query()->where('event', 'results_viewed')->exists())->toBeFalse();
});

test('a survey that is not anonymous needs one response', function (): void {
    $this->survey->update(['is_anonymous' => false]);
    $this->rows = array_slice($this->rows, 0, 1);
    surveyResultsOf($this->admin, $this->survey)->assertJsonPath('data.completed', 1);

    $this->rows = [];
    surveyResultsOf($this->admin, $this->survey)->assertJsonPath('data.is_available', false);
});

test('a survey that was changed or replaced in LimeSurvey shows a plain message', function (string $case): void {
    match ($case) {
        'another survey' => $this->remoteMarker = 'kitas',
        'repeated id' => $this->rows[1]['id'] = 1,
        'missing column in a later row' => $this->rows[4] = ['id' => 5, 'submitdate' => '1980-01-01 00:00:00'],
        'unfinished row' => $this->rows[2]['submitdate'] = null,
        'nested value' => $this->rows[3]['K1'] = ['x'],
        'missing question' => $this->rows = array_map(fn (array $row): array => ['id' => $row['id'], 'KX' => 'x'], $this->rows),
    };

    surveyResultsOf($this->admin, $this->survey)->assertConflict()->assertJsonPath('code', 'changed')->assertJsonMissingPath('data');
})->with(['another survey', 'missing question', 'repeated id', 'missing column in a later row', 'unfinished row', 'nested value']);

test('an unreachable LimeSurvey shows a plain message', function (): void {
    $this->exportStatus = 504;

    surveyResultsOf($this->admin, $this->survey)->assertServiceUnavailable()->assertJsonPath('code', 'unreachable');
});

test('answers are never stored', function (): void {
    Cache::flush();
    $cached = [];
    Event::listen(KeyWritten::class, function ($event) use (&$cached): void {
        $cached[] = serialize($event->value);
    });
    $written = [];
    DB::listen(function ($query) use (&$written): void {
        if (! str_starts_with(strtolower($query->sql), 'select')) {
            $written[] = json_encode($query->bindings);
        }
    });
    Log::spy();

    surveyResultsOf($this->admin, $this->survey)->assertOk();
    asUser($this->admin)->getJson(route('api.v1.admin.surveys.results.show', [$this->survey, 1]))->assertOk();

    expect(implode('', [...$cached, ...$written, serialize(session()->all())]))->not->toContain('Slaptas');
    Log::shouldNotHaveReceived('warning');
});

test('opening results is recorded once a day per person, without content', function (): void {
    surveyResultsOf($this->admin, $this->survey);
    surveyResultsOf($this->admin, $this->survey);
    asUser($this->admin)->getJson(route('api.v1.admin.surveys.results.show', [$this->survey, 1]));

    $activity = Activity::query()->where('event', 'results_viewed')->sole();
    expect($activity->causer_id)->toBe($this->admin->id)->and($activity->subject_id)->toBe($this->survey->id)
        ->and(json_encode($activity->toArray()))->not->toContain('Slaptas');

    $this->travel(1)->days();
    surveyResultsOf($this->admin, $this->survey);
    expect(Activity::query()->where('event', 'results_viewed')->count())->toBe(2);
});

test('an answer the survey does not offer shows a plain message instead of wrong shares', function (): void {
    $this->survey->questions()->sole()->update(['type' => SurveyQuestionType::YesNo]);
    $this->rows = array_map(fn (array $row): array => [...$row, 'K1' => 'Y'], $this->rows);
    surveyResultsOf($this->admin, $this->survey)->assertOk();

    $this->rows[0]['K1'] = 'A9';
    surveyResultsOf($this->admin, $this->survey)->assertConflict();
});

test('debug tools never see the results routes', function (): void {
    expect(config('debugbar.except'))->toContain('api/v1/admin/surveys/*/results*');
});

test('an impossible position is not found', function (string $position): void {
    asUser($this->admin)->getJson("/api/v1/admin/surveys/{$this->survey->id}/results/{$position}")->assertNotFound();
})->with(['0', '99999999999999999999']);
