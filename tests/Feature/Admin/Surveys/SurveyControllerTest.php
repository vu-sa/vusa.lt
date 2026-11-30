<?php

use App\Enums\SurveyQuestionType;
use App\Enums\SurveyStatus;
use App\Jobs\PublishSurveyToLimeSurveyJob;
use App\Jobs\SyncSurveyStatsJob;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveyQuestionTemplate;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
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
        asUser($this->user)->put(route('surveys.syncQuestions', $this->survey), ['questions' => []])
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
        expect($survey->getTranslation('name', 'en'))->toBe('Study quality');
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
        $template = SurveyQuestionTemplate::factory()->for($this->tenant)->create();
        SurveyQuestionTemplate::factory()->for(Tenant::factory())->create();
        SurveyQuestion::factory()->for($this->survey)->for($template, 'template')->create(['title' => 'Q1']);

        asUser($this->admin)->get(route('surveys.show', $this->survey))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Surveys/ShowSurvey')
                ->has('survey.questions', 1)
                ->has('questionTypes')
                ->has('questionTemplates', 1)
                ->where('questionTemplates.0.id', $template->id)
                ->whereType('survey.name', 'string')
                ->whereType('survey.questions.0.question.lt', 'string')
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

        asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), [
            'questions' => [
                [
                    'title' => 'Q1',
                    'type' => SurveyQuestionType::FivePoint->value,
                    'group_name' => ['lt' => 'Bendra', 'en' => 'General'],
                    'question' => ['lt' => 'Kaip sekasi?', 'en' => 'How are you?'],
                    'is_required' => true,
                ],
                [
                    'title' => 'Q2',
                    'type' => SurveyQuestionType::List->value,
                    'group_name' => ['lt' => 'Bendra', 'en' => 'General'],
                    'question' => ['lt' => 'Kursas?', 'en' => 'Year?'],
                    'is_required' => false,
                    'options' => [
                        ['code' => 'K1', 'label' => ['lt' => 'Pirmas', 'en' => 'First']],
                    ],
                ],
            ],
        ])->assertRedirect();

        $questions = $this->survey->fresh('questions')->questions;

        expect($questions)->toHaveCount(2);
        expect($questions->pluck('title')->all())->toBe(['Q1', 'Q2']);
        expect($questions->pluck('order')->all())->toBe([0, 1]);
    });

    test('drops options that the question type cannot use', function (): void {
        asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), [
            'questions' => [[
                'title' => 'Q1',
                'type' => SurveyQuestionType::LongText->value,
                'group_name' => ['lt' => 'Bendra'],
                'question' => ['lt' => 'Komentaras'],
                'options' => [['code' => 'X', 'label' => ['lt' => 'Nereikalingas']]],
            ]],
        ])->assertRedirect();

        expect($this->survey->fresh('questions')->questions->first()->options)->toBeNull();
    });

    test('rejects duplicate question codes', function (): void {
        $payload = [
            'title' => 'Q1',
            'type' => SurveyQuestionType::LongText->value,
            'group_name' => ['lt' => 'Bendra'],
            'question' => ['lt' => 'Klausimas'],
        ];

        asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), [
            'questions' => [$payload, array_replace($payload, ['title' => 'q1'])],
        ])->assertSessionHasErrors('questions');

        expect($this->survey->fresh('questions')->questions)->toHaveCount(0);
    });

    test('requires options for choice questions', function (): void {
        asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), [
            'questions' => [[
                'title' => 'Q1',
                'type' => SurveyQuestionType::List->value,
                'group_name' => ['lt' => 'Bendra'],
                'question' => ['lt' => 'Klausimas'],
                'options' => [],
            ]],
        ])->assertSessionHasErrors('questions.0.options');
    });

    test('rejects a question code LimeSurvey would not accept as a column name', function (): void {
        asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), [
            'questions' => [[
                'title' => '1 bad-code',
                'type' => SurveyQuestionType::LongText->value,
                'group_name' => ['lt' => 'Bendra'],
                'question' => ['lt' => 'Klausimas'],
            ]],
        ])->assertSessionHasErrors('questions.0.title');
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
        asUser($this->admin)->put(route('surveys.syncQuestions', $this->published), ['questions' => []])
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

test('question sync validates template availability against the survey tenant', function (string $state): void {
    $template = SurveyQuestionTemplate::factory()->create(match ($state) {
        'other tenant' => ['tenant_id' => Tenant::factory()],
        'inactive' => ['tenant_id' => $this->tenant->id, 'is_active' => false],
        'deleted', 'available' => ['tenant_id' => $this->tenant->id],
        'shared' => ['tenant_id' => null],
    });

    if ($state === 'deleted') {
        $template->delete();
    }

    $existing = SurveyQuestion::factory()->for($this->survey)->create();
    $response = asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), [
        'questions' => [[
            'survey_question_template_id' => $template->id,
            'title' => 'Q1',
            'type' => SurveyQuestionType::LongText->value,
            'group_name' => ['lt' => 'Bendra'],
            'question' => ['lt' => 'Naujas klausimas'],
        ]],
    ]);

    if (in_array($state, ['available', 'shared'], true)) {
        $response->assertSessionHasNoErrors();
        expect($this->survey->questions()->sole()->survey_question_template_id)->toBe($template->id);
    } else {
        $response->assertSessionHasErrors('questions.0.survey_question_template_id');
        expect($this->survey->questions()->sole()->id)->toBe($existing->id);
    }
})->with(['other tenant', 'inactive', 'deleted', 'available', 'shared']);

test('question sync keeps the provenance of a template already used by the survey', function (bool $trash): void {
    $template = SurveyQuestionTemplate::factory()->for($this->tenant)->create();
    SurveyQuestion::factory()->for($this->survey)->for($template, 'template')->create();

    if ($trash) {
        $template->delete();
    } else {
        $template->update(['is_active' => false]);
    }

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), [
        'questions' => [[
            'survey_question_template_id' => $template->id,
            'title' => 'Q1',
            'type' => SurveyQuestionType::LongText->value,
            'group_name' => ['lt' => 'Bendra'],
            'question' => ['lt' => 'Pakeistas klausimas'],
        ]],
    ])->assertSessionHasNoErrors();

    $question = $this->survey->questions()->sole();
    expect($question->survey_question_template_id)->toBe($template->id)
        ->and($question->getTranslation('question', 'lt'))->toBe('Pakeistas klausimas');
})->with(['inactive' => [false], 'trashed' => [true]]);

test('moving a survey keeps its questions and detaches unavailable template provenance', function (): void {
    $template = SurveyQuestionTemplate::factory()->for($this->tenant)->create();
    $question = SurveyQuestion::factory()->for($this->survey)->for($template, 'template')->create();
    $sharedTemplate = SurveyQuestionTemplate::factory()->create(['tenant_id' => null]);
    $sharedQuestion = SurveyQuestion::factory()->for($this->survey)->for($sharedTemplate, 'template')->create();
    $destination = Tenant::factory()->create();
    $editor = makeSurveyManager($this->tenant, '*');

    asUser($editor)->patch(route('surveys.update', $this->survey), [
        'tenant_id' => $destination->id,
        'name' => ['lt' => 'Apklausa'],
    ])->assertSessionHasNoErrors();

    expect($this->survey->fresh()->tenant_id)->toBe($destination->id)
        ->and($question->fresh()->survey_question_template_id)->toBeNull()
        ->and($question->fresh()->getTranslations('question'))->toBe($question->getTranslations('question'))
        ->and($sharedQuestion->fresh()->survey_question_template_id)->toBe($sharedTemplate->id);
});

test('a question code cannot contain an underscore', function (): void {
    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), [
        'questions' => [[
            'title' => 'Q_1',
            'type' => SurveyQuestionType::LongText->value,
            'group_name' => ['lt' => 'Bendra'],
            'question' => ['lt' => 'Klausimas'],
        ]],
    ])->assertSessionHasErrors('questions.0.title');
});

test('answer code uniqueness is case-insensitive and scoped to each question', function (): void {
    $first = [
        'title' => 'Q1',
        'type' => SurveyQuestionType::List->value,
        'group_name' => ['lt' => 'Bendra'],
        'question' => ['lt' => 'Klausimas'],
        'options' => [['code' => 'A1', 'label' => ['lt' => 'Taip']]],
    ];
    $second = array_replace($first, ['title' => 'Q2']);
    $second['options'][] = ['code' => 'a1', 'label' => ['lt' => 'Ne']];

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), [
        'questions' => [$first, $second],
    ])->assertSessionHasErrors('questions.1.options.1.code');

    array_pop($second['options']);

    asUser($this->admin)->put(route('surveys.syncQuestions', $this->survey), [
        'questions' => [$first, $second],
    ])->assertSessionHasNoErrors();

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
