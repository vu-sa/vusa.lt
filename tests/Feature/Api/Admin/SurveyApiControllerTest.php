<?php

use App\Models\Survey;
use App\Models\SurveyQuestionTemplate;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeAdminUser($this->tenant);
});

test('members without survey access get no list', function (string $route): void {
    asUser(makeUser($this->tenant))->getJson(route($route))->assertForbidden();
})->with(['api.v1.admin.surveys.index', 'api.v1.admin.surveyQuestionTemplates.index']);

test('filters surveys and leaves deleted ones to the trash', function (): void {
    $draft = Survey::factory()->for($this->tenant)->create();
    Survey::factory()->for($this->tenant)->published()->create();
    $deleted = Survey::factory()->for($this->tenant)->create();
    $deleted->delete();

    asUser($this->admin)->getJson(route('api.v1.admin.surveys.index', ['filters' => json_encode(['status' => ['draft']])]))
        ->assertOk()
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.items.0.id', $draft->id);

    asUser($this->admin)->getJson(route('api.v1.admin.surveys.index', ['showDeleted' => 'true']))
        ->assertOk()
        ->assertJsonPath('data.items.0.id', $deleted->id);
});

test('lists only the surveys of the chosen author', function (): void {
    $mine = Survey::factory()->for($this->tenant)->create();
    $mine->createdBy()->associate($this->admin)->save();
    Survey::factory()->for($this->tenant)->create();

    asUser($this->admin)->getJson(route('api.v1.admin.surveys.index', ['filters' => json_encode(['created_by_id' => [$this->admin->id]])]))
        ->assertOk()
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.items.0.id', $mine->id)
        ->assertJsonPath('data.items.0.author', $this->admin->name);
});

test('lists shared question templates', function (): void {
    $shared = SurveyQuestionTemplate::factory()->create();

    asUser($this->admin)->getJson(route('api.v1.admin.surveyQuestionTemplates.index'))
        ->assertOk()
        ->assertJsonPath('data.items.0.id', $shared->id);
});
