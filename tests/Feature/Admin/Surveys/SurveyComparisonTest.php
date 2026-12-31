<?php

use App\Actions\Surveys\CreateSurveyFromTemplate;
use App\Actions\Surveys\PublishSurveyTemplate;
use App\Models\Survey;
use App\Models\SurveyTemplate;
use App\Models\Tenant;
use App\Services\Surveys\SurveyComparisonService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->firstOrFail();
    $this->admin = makeAdminUser($this->tenant);
    $this->template = SurveyTemplate::factory()->for($this->tenant)->survey()->published()->create();
    $this->survey = app(CreateSurveyFromTemplate::class)->execute($this->admin, [
        'tenant_id' => $this->tenant->id, 'name' => ['lt' => 'Iš šablono'],
        'survey_template_version_id' => $this->template->latestVersion->id,
    ]);
});

test('a survey just made from a template matches it on the page', function (): void {
    asUser($this->admin)->get(route('surveys.show', $this->survey))->assertInertia(fn (Assert $page) => $page
        ->missing('comparison')
        ->loadDeferredProps(fn (Assert $page) => $page
            ->where('comparison.counts.questions', ['changed' => 0, 'added' => 0, 'removed' => 0, 'moved' => 0])
            ->where('comparison.counts.settings', 0)
            ->where('comparison.source.number', 1)));

    asUser($this->admin)->get(route('surveys.show', Survey::factory()->for($this->tenant)->create()))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $page) => $page->where('comparison', null)));
});

test('an edit by the author shows, a later edit of the template does not', function (): void {
    $question = $this->survey->questions()->firstOrFail();
    $question->update(['question' => ['lt' => 'Autoriaus tekstas', 'en' => '']]);
    $before = SurveyComparisonService::for($this->survey->fresh())->result();

    $draft = $this->template->draft;
    $draft['sections'][0]['questions'][0]['question'] = ['lt' => 'Šablono tekstas', 'en' => ''];
    $this->template->forceFill(['draft' => $draft])->save();
    app(PublishSurveyTemplate::class)->execute($this->template, $this->admin, $this->template->revision);
    $this->template->delete();
    $after = SurveyComparisonService::for($this->survey->fresh())->result();

    expect($before['counts']['questions']['changed'])->toBe(1)->and($after)->toBe($before);
});
