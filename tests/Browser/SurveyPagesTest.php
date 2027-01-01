<?php

use App\Enums\SurveyQuestionType;
use App\Enums\SurveyStatus;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\User;
use Database\Seeders\DocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(DocsSeeder::class);

    $this->representative = User::query()->firstWhere('email', DocsSeeder::REPRESENTATIVE_EMAIL);
    $this->representative->givePermissionTo([
        'surveys.read.padalinys',
        'surveys.create.padalinys',
        'surveys.update.padalinys',
        'surveys.delete.padalinys',
    ]);
});

/** No `$t()` call fell through to its raw key; lower-cased since CSS uppercases headings. */
function expectNoRawSurveyKeys($page): void
{
    $script = '/\b(shell|surveys|entities)\.[a-z_]+\.[a-z_]/.test(document.body.innerText.toLowerCase())';
    $page->assertScript($script, false);
}

/** The page fits the viewport at a phone and a desktop width. */
function expectSurveyPageFits($page, string $slot): void
{
    foreach ([390, 1440] as $width) {
        $page->resize($width, 900);
        $page->script('new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))');

        expect($page->script('document.documentElement.scrollWidth'))->toBeLessThanOrEqual($width)
            ->and($page->script("document.querySelector('[data-slot={$slot}]').getBoundingClientRect().width <= window.innerWidth"))->toBeTrue();
    }
}

it('shows the survey list, record page and templates without overflow or JS errors', function (): void {
    $tenantId = (int) $this->representative->tenants()->value('tenants.id');

    $survey = Survey::factory()->create([
        'tenant_id' => $tenantId,
        'created_by_id' => $this->representative->id,
        'name' => ['lt' => 'Hogvartso dėstymo kokybės apklausa', 'en' => 'Hogwarts teaching quality survey'],
        'description' => ['lt' => 'Renkame studentų atsiliepimus apie rudens semestro paskaitas ir praktikas.', 'en' => ''],
        'welcome_text' => ['lt' => 'Ačiū, kad skiri kelias minutes. Atsakymai yra anoniminiai.', 'en' => ''],
        'starts_at' => '2026-09-15 09:00:00',
        'ends_at' => '2026-10-05 23:55:00',
        'is_anonymous' => true,
        'is_listed' => true,
        'status' => SurveyStatus::Draft,
    ]);

    $section = SurveySection::factory()->create([
        'survey_id' => $survey->id,
        'title' => ['lt' => 'Dėstymo kokybė', 'en' => 'Teaching quality'],
        'order' => 0,
    ]);

    SurveyQuestion::factory()->create([
        'survey_id' => $survey->id,
        'survey_section_id' => $section->id,
        'title' => 'K1',
        'type' => SurveyQuestionType::SingleChoice,
        'question' => ['lt' => 'Kaip vertini paskaitų aiškumą?', 'en' => 'How clear were the lectures?'],
        'options' => [
            ['code' => 'A1', 'label' => ['lt' => 'Puikiai', 'en' => 'Excellent']],
            ['code' => 'A2', 'label' => ['lt' => 'Gerai', 'en' => 'Good']],
            ['code' => 'A3', 'label' => ['lt' => 'Reikia tobulinti', 'en' => 'Needs work']],
        ],
        'is_required' => true,
        'order' => 0,
    ]);

    $page = loginAsAdmin($this->representative, '/mano/surveys');
    waitForInertiaRender($page, '[data-slot=collection-page]');
    $page->assertSee('Hogvartso dėstymo kokybės apklausa');
    expectNoRawSurveyKeys($page);
    expectSurveyPageFits($page, 'collection-page');

    $page = loginAsAdmin($this->representative, "/mano/surveys/{$survey->id}");
    waitForInertiaRender($page, '[data-slot=record-title]');
    $page->assertSee('Hogvartso dėstymo kokybės apklausa');
    expectNoRawSurveyKeys($page);
    expectSurveyPageFits($page, 'record-facts');

    $page->resize(1440, 1000);
    docsScreenshot($page, 'survey-record');

    $page = loginAsAdmin($this->representative, '/mano/surveyTemplates');
    waitForInertiaRender($page, '[data-slot=collection-page]');
    expectNoRawSurveyKeys($page);
    expectSurveyPageFits($page, 'collection-page');

    $page->assertNoJavaScriptErrors();
});
