<?php

use App\Actions\Surveys\CreateSurveyFromTemplate;
use App\Enums\SurveyScale;
use App\Models\Role;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveyTemplate;
use App\Models\SurveyTemplateVersion;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Surveys\SurveyTree;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

function surveyTemplateEditor(Tenant $tenant, string $scope = 'padalinys'): User
{
    $editor = makeUser($tenant);
    $role = Role::firstOrCreate(['name' => "Survey template editor {$scope}", 'guard_name' => 'web']);
    $role->syncPermissions(array_map(fn (string $ability): string => "surveys.{$ability}.{$scope}", [
        'read', 'create', 'update', 'delete', 'forceDelete',
    ]));
    $editor->current_duties()->firstOrFail()->assignRole($role);

    return $editor;
}

function surveyTemplateDraft(array $overrides = [], array $question = []): array
{
    return ['revision' => 0, 'sections' => [array_replace([
        'id' => null,
        'key' => 'section',
        'title' => ['lt' => 'Skiltis'],
        'next' => ['type' => 'next'],
        'decides_by' => null,
        'branches' => [],
        'questions' => [array_replace([
            'id' => null,
            'key' => 'question',
            'title' => 'K1',
            'type' => 'short_text',
            'question' => ['lt' => 'Kaip sekasi?'],
        ], $question)],
    ], $overrides)]];
}

test('the library lists shared and local templates with permission flags', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $shared = SurveyTemplate::factory()->create(['created_at' => now()->subDay()]);
    $local = SurveyTemplate::factory()->for($tenant)->section()->create();
    SurveyTemplate::factory()->for(Tenant::factory())->create();

    asUser($editor)->get(route('surveyTemplates.index'))->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Surveys/IndexSurveyTemplate', false)
        ->has('templates.data', 2)
        ->where('templates.data.0.id', $local->id)
        ->where('templates.data.0.can.update', true)
        ->where('templates.data.1.id', $shared->id)
        ->where('templates.data.1.can.update', false)
        ->where('templates.data.1.can.delete', false));
});

test('a unit editor creates metadata then edits it on the record page', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $attributes = ['tenant_id' => $tenant->id, 'name' => ['lt' => 'Įžanga'], 'category' => ['lt' => 'Bendra']];

    asUser($editor)->get(route('surveyTemplates.create'))->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Surveys/CreateSurveyTemplate', false)
        ->where('canShareGlobally', false));
    asUser($editor)->post(route('surveyTemplates.store'), $attributes + ['kind' => 'section'])
        ->assertSessionHasNoErrors();

    $template = SurveyTemplate::query()->sole();
    expect($template->created_by_id)->toBe($editor->id);
    asUser($editor)->get(route('surveyTemplates.show', $template))->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Surveys/ShowSurveyTemplate', false)
        ->where('template.id', $template->id)
        ->where('template.category', ['lt' => 'Bendra', 'en' => ''])
        ->where('kind', 'section')
        ->where('revision', 0)
        ->has('draft.sections', 0)
        ->where('latestVersion', null)
        ->where('is_dirty', false));

    asUser($editor)->patch(route('surveyTemplates.update', $template), $attributes + ['kind' => 'survey'])
        ->assertSessionHasErrors('kind');
    asUser($editor)->patch(route('surveyTemplates.update', $template), ['name' => ['lt' => 'Pradžia'], 'category' => null])
        ->assertSessionHasNoErrors();

    expect($template->fresh()->getTranslation('name', 'lt'))->toBe('Pradžia')
        ->and($template->fresh()->getRawOriginal('category'))->toBeNull();
});

test('only global editors can share with all units and unit editors cannot move templates outside their scope', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $foreign = Tenant::factory()->create();
    $editor = surveyTemplateEditor($tenant);
    $local = SurveyTemplate::factory()->for($tenant)->create();
    $shared = SurveyTemplate::factory()->create();
    $attributes = ['name' => ['lt' => 'Šablonas']];

    asUser($editor)->post(route('surveyTemplates.store'), $attributes + ['kind' => 'question'])
        ->assertForbidden();
    asUser($editor)->post(route('surveyTemplates.store'), $attributes + ['kind' => 'question', 'tenant_id' => $foreign->id])
        ->assertSessionHasErrors('tenant_id');
    asUser($editor)->patch(route('surveyTemplates.update', $local), $attributes + ['tenant_id' => $foreign->id])
        ->assertSessionHasErrors('tenant_id');
    asUser($editor)->patch(route('surveyTemplates.update', $local), $attributes + ['tenant_id' => null])
        ->assertForbidden();
    asUser($editor)->patch(route('surveyTemplates.update', $shared), $attributes + ['tenant_id' => $tenant->id])
        ->assertForbidden();
    asUser($editor)->delete(route('surveyTemplates.destroy', $shared))->assertForbidden();

    $global = surveyTemplateEditor($tenant, '*');
    asUser($global)->post(route('surveyTemplates.store'), $attributes + ['kind' => 'survey', 'tenant_id' => null])
        ->assertSessionHasNoErrors();
    asUser($global)->patch(route('surveyTemplates.update', $shared), $attributes)->assertSessionHasNoErrors();
    asUser($global)->delete(route('surveyTemplates.destroy', $shared))->assertRedirect();
    $this->assertSoftDeleted($shared);
    expect($local->fresh()->tenant_id)->toBe($tenant->id);
});

test('foreign templates are forbidden on record routes', function (string $method, string $route, bool $trash): void {
    $editor = surveyTemplateEditor(Tenant::query()->firstOrFail());
    $template = SurveyTemplate::factory()->for(Tenant::factory())->create();
    if ($trash) {
        $template->delete();
    }

    asUser($editor)->call($method, route("surveyTemplates.{$route}", $template))->assertForbidden();
})->with([
    'show' => ['GET', 'show', false],
    'update' => ['PATCH', 'update', false],
    'draft' => ['PUT', 'content', false],
    'publish' => ['POST', 'publish', false],
    'delete' => ['DELETE', 'destroy', false],
    'restore' => ['PATCH', 'restore', true],
    'permanent deletion' => ['DELETE', 'forceDelete', true],
]);

test('draft saves allocate permanent keys and versions preserve them', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $template = SurveyTemplate::factory()->for($tenant)->question()->create(['draft' => ['settings' => null, 'sections' => []]]);
    $draftRoute = route('surveyTemplates.content', $template);
    $publishRoute = route('surveyTemplates.publish', $template);

    asUser($editor)->put($draftRoute, surveyTemplateDraft())->assertSessionHasNoErrors();
    $first = $template->fresh()->draft['sections'][0];
    expect(Str::isUlid($first['key']))->toBeTrue()
        ->and(Str::isUlid($first['questions'][0]['key']))->toBeTrue();
    asUser($editor)->post($publishRoute, ['revision' => $template->fresh()->revision])->assertSessionHasNoErrors();
    asUser($editor)->postJson($publishRoute, ['revision' => $template->fresh()->revision])->assertUnprocessable()->assertJsonValidationErrors('sections');

    $payload = surveyTemplateDraft(['id' => $first['key'], 'key' => 'different'], [
        'id' => $first['questions'][0]['key'],
        'key' => 'different-question',
        'question' => ['lt' => 'Ar patiko?'],
    ]);
    asUser($editor)->putJson($draftRoute, $payload)->assertUnprocessable()->assertJsonValidationErrors('revision');
    $payload['revision'] = 1;
    asUser($editor)->put($draftRoute, $payload)->assertSessionHasNoErrors();
    asUser($editor)->get(route('surveyTemplates.show', $template))->assertInertia(fn (Assert $page) => $page
        ->where('is_dirty', true)
        ->where('revision', 2)
        ->where('draft.sections.0.id', $first['key'])
        ->where('draft.sections.0.questions.0.id', $first['questions'][0]['key'])
        ->where('latestVersion.author', $editor->name));
    asUser($editor)->post($publishRoute, ['revision' => $template->fresh()->revision])->assertSessionHasNoErrors();

    [$previous, $published] = $template->versions()->orderBy('number')->get()->all();
    expect($previous->tree['sections'][0])->toBe($first)
        ->and($published->number)->toBe(2)
        ->and($published->tree['sections'][0]['key'])->toBe($first['key'])
        ->and($published->tree['sections'][0]['questions'][0]['key'])->toBe($first['questions'][0]['key'])
        ->and($published->tree['sections'][0]['questions'][0]['question']['lt'])->toBe('Ar patiko?');
});

test('draft updates refuse ids that are foreign, unknown or point at another node type', function (string $case): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $template = SurveyTemplate::factory()->for($tenant)->create();
    $foreign = SurveyTemplate::factory()->create();
    $id = match ($case) {
        'foreign' => $foreign->draft['sections'][0]['questions'][0]['key'],
        'unknown' => (string) Str::ulid(),
        'section key' => $template->draft['sections'][0]['key'],
    };

    asUser($editor)->putJson(route('surveyTemplates.content', $template), surveyTemplateDraft([], ['id' => $id]))
        ->assertForbidden();

    expect($template->fresh()->revision)->toBe(0);
})->with(['foreign', 'unknown', 'section key']);

test('question and section templates accept only their supported shapes', function (string $kind, string $case, string $field): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $template = SurveyTemplate::factory()->for($tenant)->create(['kind' => $kind]);
    $payload = surveyTemplateDraft();
    $second = surveyTemplateDraft(['key' => 'second'], ['key' => 'q2', 'title' => 'K2'])['sections'][0];

    match ($case) {
        'extra section' => $payload['sections'][] = $second,
        'extra question' => $payload['sections'][0]['questions'][] = $second['questions'][0],
        'end' => $payload['sections'][0]['next'] = ['type' => 'end'],
        'go to section' => $payload['sections'][0]['next'] = ['type' => 'section', 'key' => 'missing'],
        'branch to section' => $payload = surveyTemplateDraft([
            'decides_by' => 'question',
            'branches' => [['code' => 'Y', 'to' => ['type' => 'section', 'key' => 'missing']]],
        ], ['type' => 'yes_no', 'is_required' => true]),
    };

    asUser($editor)->putJson(route('surveyTemplates.content', $template), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    ['question', 'extra section', 'sections'],
    ['question', 'extra question', 'sections'],
    ['question', 'end', 'sections'],
    ['section', 'extra section', 'sections'],
    ['section', 'go to section', 'sections.0.next.key'],
    ['section', 'branch to section', 'sections.0.branches.0.to.key'],
]);

test('drafts enforce the same answer code rules as surveys', function (string $type, array $codes, string $error): void {
    $tenant = Tenant::query()->firstOrFail();
    $template = SurveyTemplate::factory()->for($tenant)->create();
    $payload = surveyTemplateDraft([], [
        'type' => $type,
        'options' => array_map(fn (string $code): array => ['code' => $code, 'label' => ['lt' => 'Pasirinkimas']], $codes),
    ]);

    asUser(surveyTemplateEditor($tenant))->putJson(route('surveyTemplates.content', $template), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors("sections.0.questions.0.{$error}");
})->with([
    'list max length' => ['single_choice', ['Ab1234'], 'options.0.code'],
    'multiple choice max length' => ['multiple_choice', [str_repeat('A', 21)], 'options.0.code'],
    'invalid characters' => ['multiple_choice', ['A_1'], 'options.0.code'],
    'duplicate case' => ['single_choice', ['A1', 'a1'], 'options.1.code'],
    'empty choices' => ['single_choice', [], 'options'],
]);

test('publishing rejects a blank draft or a draft with empty or unreachable sections', function (string $case, string $flash): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $template = SurveyTemplate::factory()->for($tenant)->survey()->create(['draft' => ['settings' => [], 'sections' => []]]);
    $payload = surveyTemplateDraft() + ['settings' => ['is_anonymous' => true]];

    if ($case === 'empty section') {
        $payload['sections'][0]['questions'] = [];
    }
    if ($case === 'unreachable section') {
        $payload['sections'][0]['next'] = ['type' => 'end'];
        $payload['sections'][] = surveyTemplateDraft(['key' => 'second', 'title' => ['lt' => 'Pabaiga']], [
            'key' => 'second-question', 'title' => 'K2',
        ])['sections'][0];
    }
    if ($case !== 'blank draft') {
        asUser($editor)->put(route('surveyTemplates.content', $template), $payload)->assertSessionHasNoErrors();
    }

    asUser($editor)->postJson(route('surveyTemplates.publish', $template), ['revision' => $template->fresh()->revision])->assertUnprocessable()
        ->assertJsonPath('errors.sections.0', __($flash, ['sections' => $case === 'empty section' ? 'Skiltis' : 'Pabaiga']));

    expect($template->versions()->exists())->toBeFalse();
})->with([
    ['blank draft', 'surveys.flash.template_empty'],
    ['empty section', 'surveys.flash.empty_sections'],
    ['unreachable section', 'surveys.flash.unreachable_sections'],
]);

test('published versions refuse instance updates and deletes', function (): void {
    $version = SurveyTemplateVersion::factory()->create();

    expect(fn () => $version->update(['number' => 2]))->toThrow(LogicException::class);
    expect(fn () => $version->saveQuietly())->toThrow(LogicException::class);
    expect(fn () => $version->delete())->toThrow(LogicException::class);
    expect($version->fresh()->number)->toBe(1);
});

test('draft origins are validated for new nodes and preserved for existing nodes', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $local = SurveyTemplate::factory()->for($tenant)->question()->create();
    $source = SurveyTemplateVersion::factory()->section()->create();
    $foreign = SurveyTemplateVersion::factory()->for(SurveyTemplate::factory()->for(Tenant::factory()), 'template')->create();
    $origin = ['version_id' => $source->id, 'key' => $source->tree['sections'][0]['questions'][0]['key']];

    asUser($editor)->putJson(route('surveyTemplates.content', $local), surveyTemplateDraft([], [
        'template' => ['version_id' => $foreign->id, 'key' => $foreign->tree['sections'][0]['questions'][0]['key']],
    ]))->assertUnprocessable()->assertJsonValidationErrors('sections.0.questions.0.template');
    asUser($editor)->put(route('surveyTemplates.content', $local), surveyTemplateDraft([], ['template' => $origin]))
        ->assertSessionHasNoErrors();

    $section = $local->fresh()->draft['sections'][0];
    $source->template->update(['is_active' => false]);
    $edited = surveyTemplateDraft(['id' => $section['key']], ['id' => $section['questions'][0]['key'], 'template' => null]);
    $edited['revision'] = 1;
    asUser($editor)->put(route('surveyTemplates.content', $local), $edited)->assertSessionHasNoErrors();
    asUser($editor)->post(route('surveyTemplates.publish', $local), ['revision' => $local->fresh()->revision])->assertSessionHasNoErrors();

    expect($local->versions()->sole()->tree['sections'][0]['questions'][0]['origin'])->toBe($origin);
});

function surveyTemplateBranchingDraft(): array
{
    $first = surveyTemplateDraft([
        'decides_by' => 'question',
        'branches' => [['code' => 'Y', 'to' => ['type' => 'section', 'key' => 'last']]],
    ], ['type' => 'yes_no', 'is_required' => true])['sections'][0];
    $middle = surveyTemplateDraft([
        'key' => 'middle',
        'next' => ['type' => 'section', 'key' => 'last'],
    ], [
        'key' => 'matrix',
        'title' => 'K2',
        'type' => 'likert_matrix',
        'options' => SurveyScale::Agreement->points(),
        'rows' => [['code' => 'R1', 'label' => ['lt' => 'Aiškumas']]],
    ])['sections'][0];
    $middle['questions'][] = surveyTemplateDraft([], [
        'key' => 'number',
        'title' => 'K4',
        'type' => 'number',
        'number_min' => '1.5000',
        'number_max' => 3,
    ])['sections'][0]['questions'][0];
    $last = surveyTemplateDraft(['key' => 'last', 'next' => ['type' => 'end']], [
        'key' => 'choices',
        'title' => 'K3',
        'type' => 'multiple_choice',
        'options' => [['code' => 'A1', 'label' => ['lt' => 'Taip']]],
        'has_other' => true,
        'visible_if' => ['match' => 'all', 'rules' => [
            ['question' => 'matrix', 'row' => 'R1', 'operator' => 'gte', 'value' => '2'],
            ['question' => 'number', 'operator' => 'gte', 'value' => '1.5'],
        ]],
    ])['sections'][0];

    return [
        'revision' => 0,
        'settings' => [
            'description' => ['lt' => 'Šablono aprašymas'],
            'welcome_text' => ['lt' => 'Sveiki'],
            'is_anonymous' => false,
        ],
        'sections' => [$first, $middle, $last],
    ];
}

function surveyTreeWithComparableKeys(SurveyTree $tree): array
{
    $sectionKeys = array_flip(array_column($tree->sections, 'key'));
    $questionKeys = array_flip(array_column(array_merge(...array_column($tree->sections, 'questions')), 'key'));
    $sections = [];

    foreach ($tree->sections as $section) {
        $section = Arr::except($section, ['key', 'origin', 'link']);
        if (isset($section['next']['key'])) {
            $section['next']['key'] = $sectionKeys[$section['next']['key']];
        }
        if ($section['decides_by'] !== null) {
            $section['decides_by'] = $questionKeys[$section['decides_by']];
        }
        foreach ($section['branches'] as &$branch) {
            if (isset($branch['to']['key'])) {
                $branch['to']['key'] = $sectionKeys[$branch['to']['key']];
            }
        }
        unset($branch);
        foreach ($section['questions'] as &$question) {
            $question = Arr::except($question, ['key', 'origin', 'link']);
            if ($question['visible_if'] !== null) {
                foreach ($question['visible_if']['rules'] as &$rule) {
                    $rule['question'] = $questionKeys[$rule['question']];
                }
                unset($rule);
            }
        }
        unset($question);
        $sections[] = $section;
    }

    return ['settings' => $tree->settings, 'sections' => $sections];
}

test('creating a survey copies the published tree, remaps references and links every new node', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $template = SurveyTemplate::factory()->for($tenant)->survey()->create();

    asUser($editor)->put(route('surveyTemplates.content', $template), surveyTemplateBranchingDraft())->assertSessionHasNoErrors();
    asUser($editor)->post(route('surveyTemplates.publish', $template), ['revision' => $template->fresh()->revision])->assertSessionHasNoErrors();
    $version = $template->versions()->sole();
    asUser($editor)->post(route('surveys.store'), [
        'tenant_id' => $tenant->id,
        'name' => ['lt' => 'Nauja apklausa'],
        'is_listed' => true,
        'survey_template_version_id' => $version->id,
    ])->assertSessionHasNoErrors();

    $survey = Survey::query()->with('sections.questions')->sole();
    $copied = SurveyTree::fromSurvey($survey);
    $published = SurveyTree::fromArray($version->tree);
    expect($survey->survey_template_version_id)->toBe($version->id)
        ->and($survey->is_listed)->toBeTrue()
        ->and($survey->sections)->toHaveCount(3)
        ->and(surveyTreeWithComparableKeys($copied))->toBe(surveyTreeWithComparableKeys($published));
    foreach ($copied->sections as $position => $section) {
        $source = $published->sections[$position];
        expect($section['key'])->not->toBe($source['key'])
            ->and($section['link'])->toBe(['version_id' => $version->id, 'key' => $source['key']])
            ->and($section['questions'])->toHaveCount(count($source['questions']));
        foreach ($section['questions'] as $questionPosition => $question) {
            $sourceKey = $source['questions'][$questionPosition]['key'];
            expect($question['key'])->not->toBe($sourceKey)
                ->and($question['link'])->toBe(['version_id' => $version->id, 'key' => $sourceKey]);
        }
    }
});

test('survey form settings override the version and older versions cannot create surveys', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $version = SurveyTemplateVersion::factory()->survey()->create();
    $tree = $version->tree;
    $tree['settings']['description'] = ['lt' => 'Aprašymas'];
    $tree['settings']['welcome_text'] = ['lt' => 'Sveiki'];
    $latest = SurveyTemplateVersion::factory()->for($version->template, 'template')->create(['number' => 2, 'tree' => $tree]);
    $attributes = [
        'tenant_id' => $tenant->id,
        'name' => ['lt' => 'Nauja apklausa'],
        'description' => null,
        'welcome_text' => ['lt' => 'Pradėkime'],
        'is_anonymous' => false,
    ];

    asUser($editor)->postJson(route('surveys.store'), $attributes + ['survey_template_version_id' => $version->id])
        ->assertUnprocessable()->assertJsonPath('errors.survey_template_version_id.0', __('surveys.validation.template_stale_version'));
    expect(Survey::query()->exists())->toBeFalse();

    asUser($editor)->post(route('surveys.store'), $attributes + ['survey_template_version_id' => $latest->id])
        ->assertSessionHasNoErrors();

    $survey = Survey::query()->sole();
    expect($survey->survey_template_version_id)->toBe($latest->id)
        ->and($survey->is_anonymous)->toBeFalse()
        ->and($survey->is_listed)->toBeFalse()
        ->and($survey->getTranslation('description', 'lt'))->toBeEmpty()
        ->and($survey->getTranslation('welcome_text', 'lt'))->toBe('Pradėkime');
});

test('creating a survey rolls back the record and copied nodes when a question cannot be inserted', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $template = SurveyTemplate::factory()->survey()->create();
    $tree = $template->draft;
    $duplicate = $tree['sections'][0]['questions'][0];
    $duplicate['key'] = (string) Str::ulid();
    $tree['sections'][0]['questions'][] = $duplicate;
    $version = SurveyTemplateVersion::factory()->for($template, 'template')->create(['tree' => $tree]);

    expect(fn () => app(CreateSurveyFromTemplate::class)->execute($editor, [
        'tenant_id' => $tenant->id,
        'name' => ['lt' => 'Apklausa'],
        'survey_template_version_id' => $version->id,
    ]))->toThrow(QueryException::class);

    $this->assertDatabaseCount('surveys', 0);
    $this->assertDatabaseCount('survey_sections', 0);
    $this->assertDatabaseCount('survey_questions', 0);
});

test('permanent deletion is refused for every way a version can be used', function (string $case): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $template = SurveyTemplate::factory()->for($tenant)->survey()->published()->create();
    $version = $template->versions()->sole();
    $source = $version->tree['sections'][0];

    if (in_array($case, ['draft origin', 'version origin', 'trashed template origin'], true)) {
        $target = SurveyTemplate::factory()->section()->for($tenant)->create();
        $tree = $target->draft;
        $tree['sections'][0]['origin'] = ['version_id' => $version->id, 'key' => $source['key']];
        if ($case === 'version origin') {
            SurveyTemplateVersion::factory()->for($target, 'template')->create(['tree' => $tree]);
        } else {
            $target->forceFill(['draft' => $tree])->save();
        }
        if ($case === 'trashed template origin') {
            $target->delete();
        }
    } else {
        $survey = Survey::factory()->for($tenant)->create();
        match ($case) {
            'survey', 'trashed survey' => $survey->templateVersion()->associate($version)->save(),
            'section' => $survey->sections()->sole()->update([
                'survey_template_version_id' => $version->id, 'template_key' => $source['key'],
            ]),
            'question' => SurveyQuestion::factory()->for($survey)->for($version, 'templateVersion')->create([
                'template_key' => $source['questions'][0]['key'],
            ]),
        };
        if ($case === 'trashed survey') {
            $survey->delete();
        }
    }

    $template->delete();
    asUser($editor)->delete(route('surveyTemplates.forceDelete', $template))
        ->assertRedirect()->assertSessionHas('error', __('surveys.flash.template_in_use'));

    $this->assertSoftDeleted($template);
    $this->assertModelExists($version);
})->with(['survey', 'trashed survey', 'section', 'question', 'draft origin', 'version origin', 'trashed template origin']);

test('a trashed template can be restored and an unused one can be deleted with its versions', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $template = SurveyTemplate::factory()->for($tenant)->published()->create();
    $version = $template->versions()->sole();

    asUser($editor)->delete(route('surveyTemplates.destroy', $template))->assertRedirect();
    asUser($editor)->patch(route('surveyTemplates.restore', $template))->assertSessionHas('success');
    expect($template->fresh()->trashed())->toBeFalse();
    asUser($editor)->delete(route('surveyTemplates.destroy', $template))->assertRedirect();
    asUser($editor)->delete(route('surveyTemplates.forceDelete', $template))->assertSessionHas('success');

    $this->assertModelMissing($template);
    $this->assertModelMissing($version);
});

test('usage counts distinct surveys and hides inaccessible records', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $template = SurveyTemplate::factory()->survey()->published()->create();
    $version = $template->versions()->sole();
    $key = $version->tree['sections'][0]['questions'][0]['key'];
    $local = Survey::factory()->for($tenant)->for($version, 'templateVersion')->create();
    SurveyQuestion::factory()->for($local)->for($version, 'templateVersion')->count(2)->create(['template_key' => $key]);
    Survey::factory()->for(Tenant::factory())->for($version, 'templateVersion')->create();
    Survey::factory()->for($tenant)->for($version, 'templateVersion')->create()->delete();

    $localTarget = SurveyTemplate::factory()->section()->for($tenant)->create();
    $hiddenTarget = SurveyTemplate::factory()->section()->for(Tenant::factory())->create();
    $draft = $localTarget->draft;
    $draft['sections'][0]['questions'][0]['origin'] = ['version_id' => $version->id, 'key' => $key];
    $localTarget->forceFill(['draft' => $draft])->save();
    $hiddenTarget->forceFill(['draft' => $draft])->save();

    asUser($editor)->get(route('surveyTemplates.show', $template))->assertInertia(fn (Assert $page) => $page
        ->missing('usage')
        ->reloadOnly('usage', fn (Assert $page) => $page
            ->has('usage.surveys', 1)
            ->where('usage.surveys.0.id', $local->id)
            ->where('usage.surveys.0.kind', 'survey')
            ->where('usage.surveys.0.version_number', 1)
            ->where('usage.hidden_count', 1)
            ->has('usage.templates', 1)
            ->where('usage.templates.0.id', $localTarget->id)
            ->where('usage.hidden_template_count', 1)));
});

test('survey creation refuses versions that are unavailable or not survey templates', function (string $case): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $template = SurveyTemplate::factory()->create([
        'kind' => $case === 'wrong kind' ? 'section' : 'survey',
        'tenant_id' => $case === 'foreign' ? Tenant::factory() : $tenant->id,
        'is_active' => $case !== 'inactive',
    ]);
    $versionId = $case === 'unpublished' ? $template->id
        : SurveyTemplateVersion::factory()->for($template, 'template')->create()->id;
    if ($case === 'trashed') {
        $template->delete();
    }

    asUser($editor)->postJson(route('surveys.store'), [
        'tenant_id' => $tenant->id,
        'name' => ['lt' => 'Apklausa'],
        'survey_template_version_id' => $versionId,
    ])->assertUnprocessable()->assertJsonValidationErrors('survey_template_version_id');

    $this->assertDatabaseCount('surveys', 0);
})->with(['wrong kind', 'foreign', 'inactive', 'trashed', 'unpublished']);

test('a copied survey keeps visible provenance but only active templates offer newer versions', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $version = SurveyTemplateVersion::factory()->survey()->create();
    $template = $version->template;
    $survey = app(CreateSurveyFromTemplate::class)->execute($editor, [
        'tenant_id' => $tenant->id,
        'name' => ['lt' => 'Apklausa'],
        'survey_template_version_id' => $version->id,
    ]);
    SurveyTemplateVersion::factory()->for($template, 'template')->create(['number' => 2]);

    asUser($editor)->get(route('surveys.show', $survey))->assertInertia(fn (Assert $page) => $page
        ->where('survey.template.number', 1)
        ->where('survey.template.latest_number', 2)
        ->where('survey.template.is_newer_available', true)
        ->where('survey.template.can_view', true));

    $template->update(['is_active' => false]);
    asUser($editor)->get(route('surveys.show', $survey))->assertInertia(fn (Assert $page) => $page
        ->where('survey.template.is_newer_available', false));
    $template->delete();
    asUser($editor)->get(route('surveys.show', $survey))->assertInertia(fn (Assert $page) => $page
        ->where('survey.template.is_newer_available', false)
        ->where('survey.template.can_view', false)
        ->where('survey.sections.0.template.name', $template->name)
        ->where('survey.sections.0.questions.0.template.version_id', $version->id));
});

test('publishing rejects overly long relevance expressions', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $template = SurveyTemplate::factory()->section()->for($tenant)->create();
    $options = array_map(fn (int $number): array => [
        'code' => str_repeat('A', 18).str_pad((string) $number, 2, '0', STR_PAD_LEFT),
        'label' => ['lt' => 'Pasirinkimas'],
    ], range(0, 49));
    $questions = array_map(fn (int $number): array => [
        'key' => "source{$number}",
        'title' => "K{$number}",
        'type' => 'multiple_choice',
        'question' => ['lt' => 'Klausimas'],
        'options' => $options,
    ], [1, 2, 3]);
    $questions[] = [
        'key' => 'destination',
        'title' => 'K4',
        'type' => 'short_text',
        'question' => ['lt' => 'Klausimas'],
        'visible_if' => ['match' => 'all', 'rules' => array_map(fn (int $number): array => [
            'question' => "source{$number}",
            'operator' => 'answered',
            'value' => null,
        ], [1, 2, 3])],
    ];

    asUser($editor)->put(route('surveyTemplates.content', $template), surveyTemplateDraft(['questions' => $questions]))
        ->assertSessionHasNoErrors();
    asUser($editor)->postJson(route('surveyTemplates.publish', $template), ['revision' => $template->fresh()->revision])->assertUnprocessable()
        ->assertJsonPath('errors.sections.0', __('surveys.flash.relevance_too_long'));

    expect($template->versions()->exists())->toBeFalse();
});

test('publishing refuses a draft someone changed after the author saw it', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $template = SurveyTemplate::factory()->for($tenant)->survey()->create();
    $seen = $template->revision;
    $template->forceFill(['revision' => $seen + 1])->save();

    asUser($editor)->post(route('surveyTemplates.publish', $template), ['revision' => $seen])->assertSessionHasErrors('revision');
    expect($template->versions()->count())->toBe(0);
});

test('a reader is not sent the unpublished draft', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $shared = SurveyTemplate::factory()->survey()->create(['tenant_id' => null]);

    asUser(surveyTemplateEditor($tenant))->get(route('surveyTemplates.show', $shared))
        ->assertInertia(fn (Assert $page) => $page->where('can.update', false)->has('draft.sections', 0));
});

test('a template cannot be its own source', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $template = SurveyTemplate::factory()->for($tenant)->question()->published()->create();
    $version = $template->latestVersion;

    asUser($editor)->put(route('surveyTemplates.content', $template), [...surveyTemplateDraft(question: [
        'template' => ['version_id' => $version->id, 'key' => $version->tree['sections'][0]['questions'][0]['key']],
    ]), 'revision' => $template->revision])->assertSessionHasErrors('sections.0.questions.0.template');
});

test('whoever may create surveys in a padalinys can read what they would copy', function (): void {
    [$home, $other] = Tenant::query()->limit(2)->get()->all();
    $template = SurveyTemplate::factory()->for($other)->survey()->published()->create();
    $user = makeUser($other);
    $role = Role::firstOrCreate(['name' => 'Survey creator only', 'guard_name' => 'web']);
    $role->syncPermissions(['surveys.create.padalinys']);
    $user->current_duties()->firstOrFail()->assignRole($role);
    $route = route('api.v1.admin.surveyTemplates.versions.show', [$template, $template->latestVersion]);

    asUser($user)->getJson($route)->assertOk();
    asUser(surveyTemplateEditor($home))->getJson($route)->assertForbidden();
});

test('removing the draft link leaves published usage until the referencing template is permanently deleted', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = surveyTemplateEditor($tenant);
    $source = SurveyTemplate::factory()->for($tenant)->published()->create();
    $origin = $source->versions()->sole();
    $target = SurveyTemplate::factory()->for($tenant)->section()->create();
    $link = ['version_id' => $origin->id, 'key' => $origin->tree['sections'][0]['questions'][0]['key']];

    asUser($editor)->put(route('surveyTemplates.content', $target), surveyTemplateDraft([], ['template' => $link]))
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas('survey_template_draft_origins', ['survey_template_id' => $target->id, 'origin_version_id' => $origin->id]);

    asUser($editor)->post(route('surveyTemplates.publish', $target), ['revision' => 1])->assertSessionHas('success');

    asUser($editor)->put(route('surveyTemplates.content', $target), [...surveyTemplateDraft(), 'revision' => 1])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('survey_template_draft_origins', ['survey_template_id' => $target->id, 'origin_version_id' => $origin->id]);

    $source->delete();
    asUser($editor)->delete(route('surveyTemplates.forceDelete', $source))
        ->assertSessionHas('error', __('surveys.flash.template_in_use'));

    $target->delete();
    asUser($editor)->delete(route('surveyTemplates.forceDelete', $target))->assertSessionHas('success');
    asUser($editor)->delete(route('surveyTemplates.forceDelete', $source))->assertSessionHas('success');
});
