<?php

use App\Enums\SurveyQuestionType;
use App\Enums\SurveyStatus;
use App\Jobs\PublishSurveyToLimeSurveyJob;
use App\Jobs\SyncSurveyStatsJob;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\SurveyTemplate;
use App\Models\SurveyTemplateVersion;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Surveys\SurveyFlow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

function makeSurveyManager(Tenant $tenant, string $scope = 'padalinys'): User
{
    $user = makeUser($tenant);

    $role = Role::firstOrCreate(['name' => "Test Survey Manager {$scope}", 'guard_name' => 'web']);
    $role->syncPermissions(
        Permission::query()->whereIn('name', [
            "surveys.create.{$scope}",
            "surveys.read.{$scope}",
            "surveys.update.{$scope}",
            "surveys.delete.{$scope}",
            "surveys.forceDelete.{$scope}",
        ])->get()
    );

    $user->duties()->first()->assignRole($role);

    return $user;
}

function surveySectionInput(string $key, array $questions, array $overrides = []): array
{
    return array_replace([
        'key' => $key,
        'title' => ['lt' => $key],
        'next' => ['type' => 'next'],
        'decides_by' => null,
        'branches' => [],
        'questions' => $questions,
    ], $overrides);
}

function surveyQuestionInput(string $key, string $title, array $overrides = []): array
{
    return array_replace(['key' => $key, 'title' => $title, 'type' => 'short_text', 'question' => ['lt' => 'Klausimas']], $overrides);
}

function surveyTree(array $questions): array
{
    $questions = array_map(
        fn (array $question, int $index): array => $question + ['key' => 'question-'.$index],
        $questions,
        array_keys($questions),
    );

    return ['revision' => 0, 'sections' => [surveySectionInput('Bendra', $questions)]];
}

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->admin = makeSurveyManager($this->tenant);

    $this->survey = Survey::factory()->create(['tenant_id' => $this->tenant->id]);
});

describe('unauthorized access', function (): void {
    test('cannot access index page', function (): void {
        asUser($this->user)->get(route('surveys.index'))->assertStatus(403);
    });

    test('cannot access create page', function (): void {
        asUser($this->user)->get(route('surveys.create'))->assertStatus(403);
    });

    test('cannot store a survey', function (): void {
        asUser($this->user)->post(route('surveys.store'), [
            'tenant_id' => $this->tenant->id,
            'name' => ['lt' => 'Apklausa', 'en' => 'Survey'],
        ])->assertStatus(403);

        expect(Survey::count())->toBe(1);
    });

    test('cannot view a survey', function (): void {
        asUser($this->user)->get(route('surveys.show', $this->survey))->assertStatus(403);
    });

    test('cannot update a survey', function (): void {
        asUser($this->user)->patch(route('surveys.update', $this->survey), [
            'tenant_id' => $this->tenant->id,
            'name' => ['lt' => 'Kita', 'en' => 'Other'],
        ])->assertStatus(403);
    });

    test('cannot delete a survey', function (): void {
        asUser($this->user)->delete(route('surveys.destroy', $this->survey))->assertStatus(403);

        expect(Survey::count())->toBe(1);
    });

    test('cannot sync questions', function (): void {
        asUser($this->user)->put(route('surveys.syncQuestions', $this->survey), surveyTree([]))
            ->assertStatus(403);
    });

    test('cannot request approval', function (): void {
        asUser($this->user)->post(route('surveys.requestApproval', $this->survey))->assertStatus(403);
    });
});

describe('authorized access', function (): void {
    test('can access index page', function (): void {
        asUser($this->admin)->get(route('surveys.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Surveys/IndexSurvey')
                ->has('surveys')
                ->has('surveys.data', 1)
                ->whereType('surveys.data.0.name', 'string')
                ->where('surveys.data.0.question_count', 0)
                ->has('statusOptions')
            );
    });

    test('can access create page', function (): void {
        asUser($this->admin)->get(route('surveys.create'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Surveys/CreateSurvey'));
    });

    test('can store a survey as a draft', function (): void {
        asUser($this->admin)->post(route('surveys.store'), [
            'tenant_id' => $this->tenant->id,
            'name' => ['lt' => 'Studijų kokybė', 'en' => 'Study quality'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'status' => 'active',
            'submission' => 50,
            'limesurvey_survey_id' => 111222,
            'sync_status' => 'synced',
            'is_anonymous' => true,
            'is_listed' => true,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $survey = Survey::query()->where('name->lt', 'Studijų kokybė')->sole();

        expect($survey->status)->toBe(SurveyStatus::Draft)
            ->and($survey->submission)->toBe(0)
            ->and($survey->is_listed)->toBeTrue()
            ->and($survey->created_by_id)->toBe($this->admin->id)
            ->and($survey->limesurvey_survey_id)->toBeNull()
            ->and($survey->sync_status)->toBeNull();
        expect($survey->getTranslation('name', 'en'))->toBe('Study quality')
            ->and($survey->sections()->sole()->getTranslations('title'))->toBe(['lt' => 'Klausimai', 'en' => 'Questions']);
    });

    test('rejects an end date before the start date', function (): void {
        asUser($this->admin)->post(route('surveys.store'), [
            'tenant_id' => $this->tenant->id,
            'name' => ['lt' => 'Apklausa'],
            'starts_at' => now()->addWeek()->toDateTimeString(),
            'ends_at' => now()->toDateTimeString(),
        ])->assertSessionHasErrors('ends_at');
    });

    test('round-trips survey dates as Vilnius wall time', function (string $start, string $end): void {
        $attributes = [
            'revision' => 0,
            'tenant_id' => $this->tenant->id,
            'name' => ['lt' => 'Apklausa'],
            'starts_at' => $start,
            'ends_at' => $end,
        ];

        asUser($this->admin)->patch(route('surveys.update', $this->survey), $attributes)
            ->assertSessionHasNoErrors();

        $survey = $this->survey->fresh();
        expect($survey->getRawOriginal('starts_at'))->toBe('2040-07-15 14:30:00');
        expect($survey->getRawOriginal('ends_at'))->toBe('2040-07-15 15:30:00');
        asUser($this->admin)->get(route('surveys.edit', $survey))
            ->assertInertia(fn (Assert $page) => $page
                ->where('survey.starts_at', '2040-07-15 14:30:00')
                ->where('survey.ends_at', '2040-07-15 15:30:00'));
    })->with([
        'wall clock from the editor' => ['2040-07-15 14:30:00', '2040-07-15 15:30:00'],
        'ISO with an offset' => ['2040-07-15T07:30:00-04:00', '2040-07-15T06:30:00-06:00'],
    ]);

    test('rejects survey dates outside the supported years', function (): void {
        asUser($this->admin)->post(route('surveys.store'), [
            'tenant_id' => $this->tenant->id,
            'name' => ['lt' => 'Apklausa'],
            'starts_at' => '1899-12-31 23:59:59',
            'ends_at' => '2101-01-01 00:00:00',
        ])->assertSessionHasErrors(['starts_at', 'ends_at']);
    });

    test('can view a survey with its questions and templates', function (): void {
        $version = SurveyTemplateVersion::factory()->question()->create();
        $key = $version->tree['sections'][0]['questions'][0]['key'];
        SurveyQuestion::factory()->for($this->survey)->for($version, 'templateVersion')->create(['title' => 'K1', 'template_key' => $key]);

        asUser($this->admin)->get(route('surveys.show', $this->survey))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Surveys/ShowSurvey')
                ->has('survey.sections', 1)
                ->has('survey.sections.0.questions', 1)
                ->has('questionTypes')
                ->missing('questionTemplates')
                ->where('survey.sections.0.questions.0.template.version_id', $version->id)
                ->where('survey.sections.0.questions.0.template.key', $key)
                ->where('survey.sections.0.questions.0.template.number', 1)
                ->whereType('survey.name', 'string')
                ->whereType('survey.sections.0.questions.0.question.lt', 'string')
                ->where('survey.is_editable', true)
            );
    });

    test('can delete a draft survey', function (): void {
        asUser($this->admin)->delete(route('surveys.destroy', $this->survey))->assertRedirect();

        expect(Survey::count())->toBe(0);
        expect(Survey::withTrashed()->count())->toBe(1);
    });
});

describe('question syncing', function (): void {
    test('replaces the whole question list in order', function (): void {
        SurveyQuestion::factory()->create(['survey_id' => $this->survey->id, 'title' => 'OLD']);

        asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([
            [
                'title' => 'K1',
                'type' => SurveyQuestionType::FivePoint->value,
                'question' => ['lt' => 'Kaip sekasi?', 'en' => 'How are you?'],
                'is_required' => true,
            ],
            [
                'title' => 'K2',
                'type' => SurveyQuestionType::SingleChoice->value,
                'question' => ['lt' => 'Kursas?', 'en' => 'Year?'],
                'is_required' => false,
                'options' => [
                    ['code' => 'K1', 'label' => ['lt' => 'Pirmas', 'en' => 'First']],
                ],
            ],
        ]))->assertRedirect();

        $questions = $this->survey->fresh('questions')->questions;

        expect($questions)->toHaveCount(2);
        expect($questions->pluck('title')->all())->toBe(['K1', 'K2']);
        expect($questions->pluck('order')->all())->toBe([0, 1]);
    });

    test('drops options that the question type cannot use', function (): void {
        asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([[
            'title' => 'K1',
            'type' => SurveyQuestionType::LongText->value,
            'question' => ['lt' => 'Komentaras'],
            'options' => [['code' => 'X', 'label' => ['lt' => 'Nereikalingas']]],
        ]]))->assertRedirect();

        expect($this->survey->fresh('questions')->questions->first()->options)->toBeNull();
    });

    test('rejects duplicate question codes', function (): void {
        $payload = [
            'title' => 'K1',
            'type' => SurveyQuestionType::LongText->value,
            'question' => ['lt' => 'Klausimas'],
        ];

        asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([$payload, array_replace($payload, ['title' => 'k1'])]))->assertSessionHasErrors('sections.0.questions.1.title');

        expect($this->survey->fresh('questions')->questions)->toHaveCount(0);
    });

    test('requires options for choice questions', function (): void {
        asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([[
            'title' => 'K1',
            'type' => SurveyQuestionType::SingleChoice->value,
            'question' => ['lt' => 'Klausimas'],
            'options' => [],
        ]]))->assertSessionHasErrors('sections.0.questions.0.options');
    });

    test('rejects a question code LimeSurvey would not accept as a column name', function (): void {
        asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([[
            'title' => '1 bad-code',
            'type' => SurveyQuestionType::LongText->value,
            'question' => ['lt' => 'Klausimas'],
        ]]))->assertSessionHasErrors('sections.0.questions.0.title');
    });
});

describe('published surveys are frozen', function (): void {
    beforeEach(function (): void {
        $this->published = Survey::factory()->published()->create(['tenant_id' => $this->tenant->id]);
    });

    test('cannot be edited', function (): void {
        asUser($this->admin)->get(route('surveys.edit', $this->published))->assertStatus(403);
    });

    test('cannot be updated', function (): void {
        asUser($this->admin)->patch(route('surveys.update', $this->published), [
            'tenant_id' => $this->tenant->id,
            'name' => ['lt' => 'Naujas'],
        ])->assertStatus(403);
    });

    test('cannot have their questions replaced', function (): void {
        asUser($this->admin)->put(route('surveys.syncQuestions', $this->published), surveyTree([]))
            ->assertStatus(403);
    });

    test('cannot be deleted', function (): void {
        asUser($this->admin)->delete(route('surveys.destroy', $this->published))->assertStatus(403);
    });

    test('are reported as not editable to the frontend', function (): void {
        asUser($this->admin)->get(route('surveys.show', $this->published))
            ->assertInertia(fn (Assert $page) => $page
                ->where('survey.is_editable', false)
                ->where('survey.is_published', true)
            );
    });
});

describe('tenant isolation', function (): void {
    test('cannot view a survey from another tenant', function (): void {
        $otherTenant = Tenant::factory()->create();
        $otherSurvey = Survey::factory()->create(['tenant_id' => $otherTenant->id]);

        asUser($this->admin)->get(route('surveys.show', $otherSurvey))->assertStatus(403);
    });

    test('cannot update a survey from another tenant', function (): void {
        $otherTenant = Tenant::factory()->create();
        $otherSurvey = Survey::factory()->create(['tenant_id' => $otherTenant->id]);

        asUser($this->admin)->patch(route('surveys.update', $otherSurvey), [
            'tenant_id' => $otherTenant->id,
            'name' => ['lt' => 'Kita'],
        ])->assertStatus(403);
    });
});

test('create and update reject a tenant outside the writing scope', function (): void {
    $foreignTenant = Tenant::factory()->create();
    $attributes = ['tenant_id' => $foreignTenant->id, 'name' => ['lt' => 'Kita apklausa']];

    asUser($this->admin)->post(route('surveys.store'), $attributes)->assertSessionHasErrors('tenant_id');
    asUser($this->admin)->patch(route('surveys.update', $this->survey), $attributes)->assertSessionHasErrors('tenant_id');

    expect($this->survey->fresh()->tenant_id)->toBe($this->tenant->id)
        ->and(Survey::query()->whereBelongsTo($foreignTenant)->exists())->toBeFalse();
});

test('the index hides surveys owned by a different tenant', function (): void {
    Survey::factory()->create();

    asUser($this->admin)->get(route('surveys.index'))
        ->assertInertia(fn (Assert $page) => $page->has('surveys.data', 1)->where('surveys.data.0.id', $this->survey->id));
});

test('question sync refuses unavailable and invalid template links', function (string $case): void {
    $template = SurveyTemplate::factory()->section()->create([
        'tenant_id' => $case === 'foreign' ? Tenant::factory() : $this->tenant->id,
        'is_active' => $case !== 'inactive',
    ]);
    $version = $case === 'draft' ? null : SurveyTemplateVersion::factory()->for($template, 'template')->create();
    if ($case === 'trashed') {
        $template->delete();
    }

    $section = $template->draft['sections'][0];
    $link = [
        'version_id' => match ($case) {
            'forged' => (string) Str::ulid(),
            'draft' => $template->id,
            default => $version->id,
        },
        'key' => match ($case) {
            'wrong key' => (string) Str::ulid(),
            'wrong node type' => $section['key'],
            default => $section['questions'][0]['key'],
        },
    ];
    $existing = SurveyQuestion::factory()->for($this->survey)->create();

    asUser($this->admin)->putJson(route('surveys.syncQuestions', $this->survey), surveyTree([
        surveyQuestionInput('new', 'K1', ['template' => $link]),
    ]))->assertUnprocessable()->assertJsonValidationErrors('sections.0.questions.0.template');

    expect($this->survey->questions()->sole()->id)->toBe($existing->id);
})->with(['foreign', 'inactive', 'trashed', 'draft', 'forged', 'wrong key', 'wrong node type']);

test('survey sync accepts multiple copies of the same section and question keys', function (): void {
    $version = SurveyTemplateVersion::factory()->section()->create();
    $source = $version->tree['sections'][0];
    $sectionLink = ['version_id' => $version->id, 'key' => $source['key']];
    $questionLink = ['version_id' => $version->id, 'key' => $source['questions'][0]['key']];

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), ['revision' => 0, 'sections' => [
        surveySectionInput('A', [surveyQuestionInput('one', 'K1', ['template' => $questionLink])], ['template' => $sectionLink]),
        surveySectionInput('B', [surveyQuestionInput('two', 'K2', ['template' => $questionLink])], ['template' => $sectionLink]),
    ]])->assertSessionHasNoErrors();

    expect($this->survey->sections()->pluck('template_key')->all())->toBe([$source['key'], $source['key']])
        ->and($this->survey->questions()->pluck('template_key')->all())->toBe([$questionLink['key'], $questionLink['key']]);
    expect($this->survey->questionOutline())->toContain('iš šablono „'.$version->template->getTranslation('name', 'lt').'“, 1 versija');
});

test('existing provenance survives edits, moving questions and moving the survey to another tenant', function (): void {
    $version = SurveyTemplateVersion::factory()->for(SurveyTemplate::factory()->for($this->tenant)->section(), 'template')->create();
    $source = $version->tree['sections'][0];
    $first = $this->survey->sections()->sole();
    $first->update(['survey_template_version_id' => $version->id, 'template_key' => $source['key']]);
    $question = SurveyQuestion::factory()->for($first, 'section')->for($version, 'templateVersion')->create([
        'template_key' => $source['questions'][0]['key'],
    ]);

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), ['revision' => 0, 'sections' => [
        surveySectionInput('first', [], ['id' => $first->id, 'template' => null]),
        surveySectionInput('second', [surveyQuestionInput('key', 'Edited', [
            'id' => $question->id,
            'template' => ['version_id' => (string) Str::ulid(), 'key' => (string) Str::ulid()],
        ])]),
    ]])->assertSessionHasNoErrors();

    $destination = Tenant::factory()->create();
    asUser(makeSurveyManager($this->tenant, '*'))->patch(route('surveys.update', $this->survey), [
        'revision' => 1,
        'tenant_id' => $destination->id,
        'name' => ['lt' => 'Apklausa'],
    ])->assertSessionHasNoErrors();

    expect($this->survey->fresh()->tenant_id)->toBe($destination->id)
        ->and($first->fresh()->survey_template_version_id)->toBe($version->id)
        ->and($first->fresh()->template_key)->toBe($source['key'])
        ->and($question->fresh()->survey_section_id)->not->toBe($first->id)
        ->and($question->fresh()->title)->toBe('Edited')
        ->and($question->fresh()->survey_template_version_id)->toBe($version->id)
        ->and($question->fresh()->template_key)->toBe($source['questions'][0]['key']);
});

test('a previous survey link can be reinserted while its template is unavailable', function (bool $trash): void {
    $version = SurveyTemplateVersion::factory()->question()->create();
    $key = $version->tree['sections'][0]['questions'][0]['key'];
    $old = SurveyQuestion::factory()->for($this->survey)->for($version, 'templateVersion')->create(['template_key' => $key]);
    if ($trash) {
        $version->template->delete();
    } else {
        $version->template->update(['is_active' => false]);
    }

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([
        surveyQuestionInput('key', 'K1', ['template' => ['version_id' => $version->id, 'key' => $key]]),
    ]))->assertSessionHasNoErrors();

    expect($this->survey->questions()->sole()->id)->not->toBe($old->id)
        ->and($this->survey->questions()->sole()->template_key)->toBe($key);
})->with(['inactive' => [false], 'trashed' => [true]]);

test('a question code cannot contain an underscore', function (): void {
    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([[
        'title' => 'K_1',
        'type' => SurveyQuestionType::LongText->value,
        'question' => ['lt' => 'Klausimas'],
    ]]))->assertSessionHasErrors('sections.0.questions.0.title');
});

test('answer code uniqueness is case-insensitive and scoped to each question', function (): void {
    $first = [
        'title' => 'K1',
        'type' => SurveyQuestionType::SingleChoice->value,
        'question' => ['lt' => 'Klausimas'],
        'options' => [['code' => 'A1', 'label' => ['lt' => 'Taip']]],
    ];
    $second = array_replace($first, ['title' => 'K2']);
    $second['options'][] = ['code' => 'a1', 'label' => ['lt' => 'Ne']];

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([$first, $second]))->assertSessionHasErrors('sections.0.questions.1.options.1.code');

    array_pop($second['options']);

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([$first, $second]))->assertSessionHasNoErrors();

    expect($this->survey->questions()->count())->toBe(2);
});

test('survey trash guards bind managers and super admins', function (SurveyStatus $status, ?int $remoteId): void {
    $survey = Survey::factory()->for($this->tenant)->create([
        'status' => $status,
        'limesurvey_survey_id' => $remoteId,
    ]);
    $superAdmin = makeAdminUser($this->tenant);

    foreach ([$this->admin, $superAdmin] as $actor) {
        asUser($actor)->delete(route('surveys.destroy', $survey))->assertForbidden();
    }

    expect($survey->fresh()->trashed())->toBeFalse();
    $survey->forceFill(['deleted_at' => now()])->save();

    foreach ([$this->admin, $superAdmin] as $actor) {
        asUser($actor)->delete(route('surveys.forceDelete', $survey))->assertForbidden();
    }

    expect($survey->fresh())->not->toBeNull();
})->with([
    'reserved draft' => [SurveyStatus::Draft, 123456],
    'pending approval' => [SurveyStatus::PendingApproval, null],
    'approved' => [SurveyStatus::Approved, null],
    'active' => [SurveyStatus::Active, 123456],
    'closed' => [SurveyStatus::Closed, 123456],
]);

test('a draft can be trashed and then permanently deleted', function (): void {
    asUser($this->admin)->delete(route('surveys.forceDelete', $this->survey))->assertForbidden();
    asUser($this->admin)->delete(route('surveys.destroy', $this->survey))->assertRedirect(route('surveys.index'));
    $this->assertSoftDeleted($this->survey);
    asUser($this->admin)->delete(route('surveys.forceDelete', $this->survey))->assertRedirect();
    $this->assertModelMissing($this->survey);
});

test('resync retries an approved survey with a reserved ID and refreshes published surveys', function (
    SurveyStatus $status,
    bool $published,
    string $job,
): void {
    Queue::fake();
    $survey = Survey::factory()->for($this->tenant)->create([
        'status' => $status,
        'limesurvey_survey_id' => 123456,
    ]);

    expect($survey->isPublished())->toBe($published);
    asUser($this->admin)->post(route('surveys.resync', $survey))->assertRedirect()->assertSessionHas('info');

    Queue::assertPushed($job);
})->with([
    'reserved' => [SurveyStatus::Approved, false, PublishSurveyToLimeSurveyJob::class],
    'active' => [SurveyStatus::Active, true, SyncSurveyStatsJob::class],
    'closed' => [SurveyStatus::Closed, true, SyncSurveyStatsJob::class],
]);

test('a reserved draft is still editable and cannot be resynced', function (): void {
    Queue::fake();
    $this->survey->forceFill(['limesurvey_survey_id' => 123456])->save();

    expect($this->survey->isEditable())->toBeTrue();
    asUser(makeAdminUser($this->tenant))->post(route('surveys.resync', $this->survey))->assertForbidden();

    Queue::assertNotPushed(PublishSurveyToLimeSurveyJob::class);
});

test('sync keeps ids across code swaps and section moves and returns references by id', function (): void {
    $first = $this->survey->sections()->sole();
    $removed = SurveySection::factory()->for($this->survey)->create();
    $decider = SurveyQuestion::factory()->ofType(SurveyQuestionType::SingleChoice)->for($this->survey)->create(['title' => 'K1', 'is_required' => true]);
    $moved = SurveyQuestion::factory()->for($this->survey)->create(['survey_section_id' => $removed->id, 'title' => 'K2']);
    $discarded = SurveyQuestion::factory()->for($this->survey)->create(['survey_section_id' => $removed->id, 'title' => 'K3']);
    $first->update(['next_section_id' => $removed->id]);
    $condition = ['match' => 'all', 'rules' => [['question' => 'decider', 'operator' => 'is', 'value' => 'A1']]];

    $payload = ['revision' => 0, 'sections' => [
        surveySectionInput('first', [
            surveyQuestionInput('decider', 'K2', [
                'id' => $decider->id,
                'type' => 'single_choice',
                'is_required' => true,
                'options' => $decider->options,
            ]),
        ], [
            'id' => $first->id,
            'decides_by' => 'decider',
            'next' => ['type' => 'section', 'key' => 'second'],
            'branches' => [['code' => 'A2', 'to' => ['type' => 'end']]],
        ]),
        surveySectionInput('second', [
            surveyQuestionInput('moved', 'K1', ['id' => $moved->id, 'visible_if' => $condition]),
        ], ['intro' => ['en' => 'New introduction']]),
    ]];

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), $payload)->assertSessionHasNoErrors();

    $second = $this->survey->sections()->where('order', 1)->sole();
    expect($decider->fresh()->title)->toBe('K2')
        ->and($moved->fresh()->title)->toBe('K1')
        ->and($moved->fresh()->survey_section_id)->toBe($second->id)
        ->and($discarded->fresh())->toBeNull()
        ->and($removed->fresh())->toBeNull();

    asUser($this->admin)->get(route('surveys.show', $this->survey))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('survey.questions')
            ->where('survey.sections.0.next', ['type' => 'section', 'section_id' => $second->id])
            ->where('survey.sections.0.decides_by_question_id', $decider->id)
            ->where('survey.sections.0.branches.0.to', ['type' => 'end', 'section_id' => null])
            ->where('survey.sections.1.intro', ['lt' => '', 'en' => 'New introduction'])
            ->where('survey.sections.1.questions.0.visible_if.rules.0', [
                'question_id' => $decider->id, 'row' => null, 'operator' => 'is', 'value' => 'A1',
            ]));

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), ['revision' => 1, 'sections' => [
        surveySectionInput('first', [surveyQuestionInput('moved', 'K1', ['id' => $moved->id])], ['id' => $first->id]),
    ]])->assertSessionHasNoErrors();

    expect($first->fresh()->next_section_id)->toBeNull()
        ->and($first->fresh()->decides_by_question_id)->toBeNull()
        ->and($first->fresh()->branches)->toBe([])
        ->and($second->fresh())->toBeNull()
        ->and($decider->fresh())->toBeNull()
        ->and($moved->fresh()->visible_if)->toBeNull();
});

test('a question factory can use a section without creating another survey', function (): void {
    $section = $this->survey->sections()->sole();

    $question = SurveyQuestion::factory()->for($section, 'section')->create();

    expect($question->survey_id)->toBe($this->survey->id)
        ->and($question->survey_section_id)->toBe($section->id)
        ->and(Survey::count())->toBe(1);
});

test('sync refuses ids that belong to a different survey', function (string $kind): void {
    $other = Survey::factory()->for($this->tenant)->create();
    $section = $other->sections()->sole();
    $question = SurveyQuestion::factory()->for($other)->create();
    $payload = surveyTree([surveyQuestionInput('question', 'K1')]);

    if ($kind === 'section') {
        $payload['sections'][0]['id'] = $section->id;
    } else {
        $payload['sections'][0]['questions'][0]['id'] = $question->id;
    }

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), $payload)->assertForbidden();

    expect($other->sections()->sole()->id)->toBe($section->id)
        ->and($other->questions()->sole()->id)->toBe($question->id)
        ->and($this->survey->questions()->count())->toBe(0);
})->with(['section', 'question']);

test('sync refuses references to removed sections and questions before making changes', function (): void {
    $first = $this->survey->sections()->sole();
    $second = SurveySection::factory()->for($this->survey)->create();
    $question = SurveyQuestion::factory()->for($this->survey)->create(['survey_section_id' => $second->id]);
    $payload = ['revision' => 0, 'sections' => [surveySectionInput('first', [
        surveyQuestionInput('kept', 'K1', [
            'visible_if' => ['match' => 'all', 'rules' => [['question' => 'removed-question', 'operator' => 'answered', 'value' => null]]],
        ]),
    ], [
        'id' => $first->id,
        'next' => ['type' => 'section', 'key' => 'removed-section'],
    ])]];

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), $payload)->assertSessionHasErrors([
        'sections.0.next.key',
        'sections.0.questions.0.visible_if.rules.0.question',
    ]);

    expect($second->fresh())->not->toBeNull()
        ->and($question->fresh())->not->toBeNull();
});

test('sync requires at least one section and a Lithuanian title', function (): void {
    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), ['revision' => 0, 'sections' => []])->assertSessionHasErrors('sections');
    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), [
        'sections' => [surveySectionInput('draft', [], ['title' => ['en' => 'Title']])],
    ])->assertSessionHasErrors('sections.0.title.lt');

    expect($this->survey->sections()->count())->toBe(1);
});

test('sync validates visibility operators and values against the earlier question', function (
    string $type, string $operator, mixed $value, array $ruleChanges, ?string $error, bool $hasOther = false,
): void {
    $codes = SurveyQuestionType::from($type)->hasScale() ? ['1', '2', 'NA'] : ['A1', 'A2'];
    $options = array_map(fn (string $code): array => ['code' => $code, 'label' => ['lt' => $code]], $codes);
    $rule = array_replace(['question' => 'source', 'operator' => $operator, 'value' => $value], $ruleChanges);
    $payload = ['revision' => 0, 'sections' => [
        surveySectionInput('source-section', [surveyQuestionInput('source', 'K1', [
            'type' => $type, 'options' => $options, 'has_other' => $hasOther,
            'rows' => [['code' => 'R1', 'label' => ['lt' => 'Teiginys']]],
        ])]),
        surveySectionInput('target-section', [surveyQuestionInput('target', 'K2', [
            'visible_if' => ['match' => 'any', 'rules' => [$rule]],
        ])]),
    ]];

    $response = asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), $payload);

    if ($error === null) {
        $response->assertSessionHasNoErrors();
        expect($this->survey->questions()->where('title', 'K2')->sole()->visible_if['rules'][0]['question_id'])
            ->toBe($this->survey->questions()->where('title', 'K1')->sole()->id);
    } else {
        $response->assertSessionHasErrors('sections.1.questions.0.visible_if.rules.0.'.$error);
    }
})->with([
    'future or self' => ['short_text', 'answered', null, ['question' => 'target'], 'question'],
    'choice is' => ['single_choice', 'is', 'A1', [], null],
    'choice is not' => ['single_choice', 'is_not', 'A2', [], null],
    'choice any of' => ['single_choice', 'any_of', ['A1', 'A2'], [], null],
    'choice any of invalid' => ['single_choice', 'any_of', ['A1', 'A3'], [], 'value'],
    'choice unknown code' => ['single_choice', 'is', '-oth-', [], 'value'],
    'multiple includes' => ['multiple_choice', 'includes', 'A1', [], null],
    'multiple excludes' => ['multiple_choice', 'excludes', 'A2', [], null],
    'multiple cannot use is' => ['multiple_choice', 'is', 'A1', [], 'operator'],
    'rating at least' => ['five_point', 'gte', 4, [], null],
    'rating at most' => ['five_point', 'lte', 4, [], null],
    'rating is not' => ['five_point', 'is_not', '4', [], null],
    'rating out of range' => ['five_point', 'is', 6, [], 'value'],
    'rating fractional' => ['five_point', 'lte', 2.5, [], 'value'],
    'text answered' => ['short_text', 'answered', null, [], null],
    'text not answered' => ['long_text', 'not_answered', null, [], null],
    'text cannot compare' => ['long_text', 'is', 'A1', [], 'operator'],
    'Other in a list' => ['dropdown', 'is', '-oth-', [], null, true],
    'Other box' => ['multiple_choice', 'includes', 'other', [], null, true],
    'Other box that is not offered' => ['multiple_choice', 'includes', 'other', [], 'value'],
    'yes or no' => ['yes_no', 'is', 'Y', [], null],
    'yes or no unknown' => ['yes_no', 'is', 'A1', [], 'value'],
    'number at least' => ['number', 'gte', -2.5, [], null],
    'number text' => ['number', 'gte', '1 || 1', [], 'value'],
    'scale no opinion' => ['likert', 'is', 'NA', [], null],
    'scale at least no opinion' => ['likert', 'gte', 'NA', [], 'value'],
    'matrix row' => ['likert_matrix', 'gte', 2, ['row' => 'R1'], null],
    'matrix without a row' => ['likert_matrix', 'gte', 2, [], 'row'],
    'matrix unknown row' => ['likert_matrix', 'gte', 2, ['row' => 'R9'], 'row'],
    'date cannot compare' => ['date', 'is', '2026-01-01', [], 'operator'],
    'row on a scalar' => ['five_point', 'gte', 4, ['row' => 'R1'], 'row'],
]);

test('sync limits visibility to one through ten rules', function (int $count): void {
    $payload = surveyTree([
        surveyQuestionInput('source', 'K1'),
        surveyQuestionInput('target', 'K2', [
            'visible_if' => [
                'match' => 'all',
                'rules' => array_fill(0, $count, ['question' => 'source', 'operator' => 'answered', 'value' => null]),
            ],
        ]),
    ]);

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), $payload)
        ->assertSessionHasErrors('sections.0.questions.1.visible_if.rules');
})->with([0, 11]);

test('sync validates a section decision and each branch destination and code', function (string $case, string $error): void {
    $options = [['code' => 'A1', 'label' => ['lt' => 'Taip']]];
    $decider = surveyQuestionInput('decider', 'K2', ['type' => 'single_choice', 'is_required' => true, 'options' => $options]);
    $section = surveySectionInput('first', [surveyQuestionInput('other', 'K1'), $decider], [
        'decides_by' => 'decider',
        'branches' => [['code' => 'A1', 'to' => ['type' => 'section', 'key' => 'second']]],
    ]);

    match ($case) {
        'different section' => $section['decides_by'] = 'outside',
        'optional' => $section['questions'][1]['is_required'] = false,
        'wrong type' => $section['questions'][1]['type'] = 'multiple_choice',
        'conditional' => $section['questions'][1]['visible_if'] = ['match' => 'all', 'rules' => [['question' => 'other', 'operator' => 'answered', 'value' => null]]],
        'unknown branch code' => $section['branches'][0]['code'] = 'A2',
        'duplicate branch code' => $section['branches'][] = $section['branches'][0],
        'self branch' => $section['branches'][0]['to']['key'] = 'first',
        'self default' => $section['next'] = ['type' => 'section', 'key' => 'first'],
        'cross-kind duplicate key' => $section['questions'][0]['key'] = 'first',
    };

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), ['revision' => 0, 'sections' => [
        $section,
        surveySectionInput('second', [surveyQuestionInput('outside', 'K3')]),
    ]])->assertSessionHasErrors('sections.0.'.$error);
})->with([
    ['different section', 'decides_by'], ['optional', 'decides_by'], ['wrong type', 'decides_by'], ['conditional', 'decides_by'],
    ['unknown branch code', 'branches.0.code'], ['duplicate branch code', 'branches.1.code'], ['self branch', 'branches.0.to.key'],
    ['self default', 'next.key'], ['cross-kind duplicate key', 'questions.0.key'],
]);

test('sync refuses question codes reserved by LimeSurvey', function (string $code): void {
    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([surveyQuestionInput('q', $code)]))
        ->assertSessionHasErrors('sections.0.questions.0.title');
})->with(['Q1', 'q2Suffix', 'ID', 'Token', 'submitdate', 'lastpage', 'startlanguage', 'seed', 'startdate', 'datestamp', 'ipaddr', 'refurl', 'quota_exit', 'other', 'time', 'comment']);

test('sync refuses reserved option codes', function (string $code): void {
    $question = surveyQuestionInput('multi', 'K1', ['type' => 'multiple_choice', 'options' => [['code' => $code, 'label' => ['lt' => 'Variantas']]]]);

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([$question]))
        ->assertSessionHasErrors('sections.0.questions.0.options.0.code');
})->with(['Other', 'otherchecked', 'Time', 'COMMENT']);

test('sync validates scales, matrix statements and number limits', function (array $fields, string $error): void {
    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([surveyQuestionInput('q', 'K1', $fields)]))
        ->assertSessionHasErrors('sections.0.questions.0.'.$error);
})->with([
    'gap in the points' => [['type' => 'likert', 'options' => [['code' => '1', 'label' => ['lt' => 'a']], ['code' => '3', 'label' => ['lt' => 'b']]]], 'options'],
    'no opinion alone' => [['type' => 'likert', 'options' => [['code' => 'NA', 'label' => ['lt' => 'a']]]], 'options'],
    'matrix without statements' => [['type' => 'likert_matrix', 'options' => [['code' => '1', 'label' => ['lt' => 'a']], ['code' => '2', 'label' => ['lt' => 'b']]]], 'rows'],
    'no whole number between the limits' => [['type' => 'number', 'number_min' => 0.2, 'number_max' => 0.8, 'is_integer' => true], 'number_max'],
    'reversed limits' => [['type' => 'number', 'number_min' => 5, 'number_max' => 1], 'number_max'],
]);

test('a question keeps only the fields its type uses', function (): void {
    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([
        surveyQuestionInput('text', 'K1', ['has_other' => true, 'number_min' => 1, 'options' => [['code' => 'A1', 'label' => ['lt' => 'a']]]]),
        surveyQuestionInput('number', 'K2', ['type' => 'number', 'number_min' => 1, 'number_max' => 2.5, 'is_integer' => true]),
    ]))->assertSessionHasNoErrors();

    [$text, $number] = $this->survey->questions()->get()->sortBy('title')->values()->all();

    expect($text->only(['has_other', 'number_min', 'options', 'rows']))->toBe(['has_other' => false, 'number_min' => null, 'options' => null, 'rows' => null])
        ->and($number->only(['number_min', 'number_max', 'is_integer']))->toBe(['number_min' => 1.0, 'number_max' => 2.5, 'is_integer' => true]);
});

test('a yes or no question with a branch for each answer leaves no default path', function (): void {
    $decider = surveyQuestionInput('decider', 'K1', ['type' => 'yes_no', 'is_required' => true]);

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), ['revision' => 0, 'sections' => [
        surveySectionInput('first', [$decider], ['decides_by' => 'decider', 'branches' => [
            ['code' => 'Y', 'to' => ['type' => 'section', 'key' => 'third']],
            ['code' => 'N', 'to' => ['type' => 'end']],
        ]]),
        surveySectionInput('second', [surveyQuestionInput('b', 'K2')]),
        surveySectionInput('third', [surveyQuestionInput('c', 'K3')]),
    ]])->assertSessionHasNoErrors();

    $flow = new SurveyFlow($this->survey->sections()->with('questions')->get());

    expect($flow->reachableSections())->toHaveCount(2);
});

test('sync answers malformed and repeated ids with a validation error', function (): void {
    $section = $this->survey->sections()->sole();

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), ['revision' => 0, 'sections' => [
        surveySectionInput('first', [], ['id' => $section->id]),
        surveySectionInput('second', [], ['id' => []]),
    ]])->assertSessionHasErrors('sections.1.id');

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), ['revision' => 0, 'sections' => [
        surveySectionInput('first', [], ['id' => $section->id]),
        surveySectionInput('second', [], ['id' => strtoupper($section->id)]),
    ]])->assertSessionHasErrors('sections.1.id');
});

test('sync refuses a tree based on an outdated copy instead of deleting what another tab added', function (): void {
    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), [...surveyTree([surveyQuestionInput('q', 'K1')]), 'revision' => 0])
        ->assertSessionHasNoErrors();
    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), [...surveyTree([]), 'revision' => 0])
        ->assertSessionHasErrors('revision');

    expect($this->survey->questions()->count())->toBe(1)->and($this->survey->fresh()->content_revision)->toBe(1);
});

test('settings invalidate old question saves and approval submissions', function (): void {
    $attributes = ['tenant_id' => $this->tenant->id, 'name' => ['lt' => 'Naujas pavadinimas'], 'revision' => 0];

    asUser($this->admin)->patch(route('surveys.update', $this->survey), $attributes)->assertSessionHasNoErrors();
    expect($this->survey->fresh()->content_revision)->toBe(1);

    asUser($this->admin)->patch(route('surveys.update', $this->survey), $attributes)->assertSessionHasErrors('revision');
    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), surveyTree([]))->assertSessionHasErrors('revision');
    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), ['sections' => surveyTree([])['sections']])->assertSessionHasErrors('revision');
    asUser($this->admin)->post(route('surveys.requestApproval', $this->survey), ['revision' => 0])
        ->assertSessionHas('error', __('surveys.validation.survey_revision'));
    expect($this->survey->fresh()->status)->toBe(SurveyStatus::Draft);
});
