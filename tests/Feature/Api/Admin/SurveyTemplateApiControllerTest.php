<?php

use App\Models\Role;
use App\Models\Survey;
use App\Models\SurveyTemplate;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

function surveyTemplateApiEditor(Tenant $tenant): User
{
    $editor = makeUser($tenant);
    $role = Role::firstOrCreate(['name' => 'Survey template API editor', 'guard_name' => 'web']);
    $role->syncPermissions(['surveys.read.padalinys', 'surveys.update.padalinys']);
    $editor->current_duties()->firstOrFail()->assignRole($role);

    return $editor;
}

test('the index scopes templates and counts facets for kind, tenant and activity', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateApiEditor($tenant);
    $shared = SurveyTemplate::factory()->create();
    $local = SurveyTemplate::factory()->section()->for($tenant)->create(['is_active' => false]);
    SurveyTemplate::factory()->for(Tenant::factory())->create();

    asUser($editor)->getJson(route('api.v1.admin.surveyTemplates.index', [
        'include_facets' => 'true',
        'facet_values' => json_encode(['kind' => ['section'], 'tenant.id' => [(string) $tenant->id], 'is_active' => ['true']]),
    ]))->assertOk()->assertJsonCount(2, 'data.items')
        ->assertJsonFragment(['id' => $shared->id])
        ->assertJsonFragment(['id' => $local->id])
        ->assertJsonStructure(['data' => ['facets' => ['kind', 'tenant.id', 'is_active']]]);

    asUser($editor)->getJson(route('api.v1.admin.surveyTemplates.index', [
        'filters' => json_encode(['kind' => ['section']]),
    ]))->assertOk()
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.items.0.id', $local->id);
});

test('choices include only published active local and shared templates', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateApiEditor($tenant);
    $local = SurveyTemplate::factory()->question()->for($tenant)->published()->create();
    $shared = SurveyTemplate::factory()->section()->published()->create();
    $draft = SurveyTemplate::factory()->for($tenant)->create();
    $foreign = SurveyTemplate::factory()->for(Tenant::factory())->published()->create();
    $inactive = SurveyTemplate::factory()->published()->create(['is_active' => false]);
    $trashed = SurveyTemplate::factory()->published()->create();
    $trashed->delete();
    $survey = Survey::factory()->for($tenant)->create();
    $latest = $local->versions()->create(['number' => 2, 'tree' => $local->draft]);

    asUser($editor)->getJson(route('api.v1.admin.surveyTemplates.choices', ['survey_id' => $survey->id]))
        ->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonFragment(['id' => $shared->id, 'kind' => 'section', 'question_count' => 1])
        ->assertJsonFragment(['id' => $local->id, 'type' => 'long_text', 'version_id' => $latest->id, 'version_number' => 2])
        ->assertJsonMissing(['id' => $draft->id])
        ->assertJsonMissing(['id' => $foreign->id])
        ->assertJsonMissing(['id' => $inactive->id])
        ->assertJsonMissing(['id' => $trashed->id]);

    asUser($editor)->getJson(route('api.v1.admin.surveyTemplates.choices', ['tenant_id' => $tenant->id, 'kind' => 'question']))
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $local->id);
});

test('choices and version routes enforce tenant and scoped binding access', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $foreignTenant = Tenant::factory()->create();
    $editor = surveyTemplateApiEditor($tenant);
    $local = SurveyTemplate::factory()->for($tenant)->published()->create();
    $foreign = SurveyTemplate::factory()->for($foreignTenant)->published()->create();
    $foreignSurvey = Survey::factory()->for($foreignTenant)->create();
    $localVersion = $local->versions()->sole();
    $foreignVersion = $foreign->versions()->sole();

    asUser($editor)->getJson(route('api.v1.admin.surveyTemplates.choices', ['tenant_id' => $foreignTenant->id]))
        ->assertForbidden();
    asUser($editor)->getJson(route('api.v1.admin.surveyTemplates.choices', ['survey_id' => $foreignSurvey->id]))
        ->assertForbidden();
    asUser($editor)->getJson(route('api.v1.admin.surveyTemplates.versions.show', [$foreign, $foreignVersion]))
        ->assertForbidden();
    asUser($editor)->getJson(route('api.v1.admin.surveyTemplates.versions.show', [$local, $foreignVersion]))
        ->assertNotFound();
    asUser($editor)->getJson(route('api.v1.admin.surveyTemplates.versions.show', [$local, $localVersion]))
        ->assertOk()
        ->assertJsonPath('data.template_id', $local->id)
        ->assertJsonPath('data.tree.sections.0.key', $localVersion->tree['sections'][0]['key']);

    asUser(makeUser($tenant))->getJson(route('api.v1.admin.surveyTemplates.choices'))->assertForbidden();
});

test('a survey author can pick and preview usable templates without library access', function (string $ability): void {
    $tenant = Tenant::query()->firstOrFail();
    $author = makeUser($tenant);
    $role = Role::create(['name' => "Survey template {$ability} only", 'guard_name' => 'web']);
    $role->givePermissionTo("surveys.{$ability}.padalinys");
    $author->current_duties()->firstOrFail()->assignRole($role);
    $shared = SurveyTemplate::factory()->published()->create();
    $local = SurveyTemplate::factory()->for($tenant)->published()->create();
    $foreign = SurveyTemplate::factory()->for(Tenant::factory())->published()->create();
    $context = $ability === 'create'
        ? ['tenant_id' => $tenant->id]
        : ['survey_id' => Survey::factory()->for($tenant)->create()->id];

    asUser($author)->getJson(route('api.v1.admin.surveyTemplates.index'))->assertForbidden();
    asUser($author)->getJson(route('api.v1.admin.surveyTemplates.choices', $context))->assertOk()->assertJsonCount(2, 'data');
    foreach ([$local, $shared] as $template) {
        asUser($author)->getJson(route('api.v1.admin.surveyTemplates.versions.show', [$template, $template->versions()->sole()]))->assertOk();
    }
    asUser($author)->getJson(route('api.v1.admin.surveyTemplates.versions.show', [$foreign, $foreign->versions()->sole()]))->assertForbidden();
})->with(['create', 'update']);
