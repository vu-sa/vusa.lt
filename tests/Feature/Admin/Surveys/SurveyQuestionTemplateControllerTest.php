<?php

use App\Enums\SurveyQuestionType;
use App\Models\Role;
use App\Models\SurveyQuestionTemplate;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->firstOrFail();
    $this->editor = makeUser($this->tenant);
    $role = Role::firstOrCreate(['name' => 'Question bank editor', 'guard_name' => 'web']);
    $role->syncPermissions(['surveys.read.padalinys', 'surveys.create.padalinys', 'surveys.update.padalinys', 'surveys.delete.padalinys']);
    $this->editor->current_duties()->firstOrFail()->assignRole($role);

    $this->attributes = [
        'tenant_id' => $this->tenant->id,
        'title' => 'T1',
        'type' => SurveyQuestionType::FivePoint->value,
        'category' => ['lt' => 'Bendra'],
        'question' => ['lt' => 'Kaip vertini?'],
    ];
});

test('the bank shows unit and shared templates and hides those of other units', function (): void {
    $local = SurveyQuestionTemplate::factory()->for($this->tenant)->create(['order' => 1]);
    $global = SurveyQuestionTemplate::factory()->create(['order' => 2]);
    SurveyQuestionTemplate::factory()->for(Tenant::factory())->create();

    asUser($this->editor)->get(route('surveyQuestionTemplates.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Surveys/IndexSurveyQuestionTemplate')
            ->has('templates.data', 2)
            ->where('templates.data.0.id', $local->id)
            ->where('templates.data.0.can.update', true)
            ->where('templates.data.1.id', $global->id)
            ->where('templates.data.1.can.update', false)
            ->where('templates.data.1.can.delete', false)
        );

    expect($this->editor->can('view', $global))->toBeTrue();
});

test('a unit editor can create and edit a local question template', function (): void {
    asUser($this->editor)->post(route('surveyQuestionTemplates.store'), $this->attributes)
        ->assertRedirect(route('surveyQuestionTemplates.index'))->assertSessionHasNoErrors();

    $template = SurveyQuestionTemplate::query()->sole();

    asUser($this->editor)->get(route('surveyQuestionTemplates.edit', $template))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Surveys/EditSurveyQuestionTemplate')
            ->where('template.id', $template->id)
            ->where('template.category', ['lt' => 'Bendra', 'en' => ''])
            ->where('template.question', ['lt' => 'Kaip vertini?', 'en' => ''])
            ->where('canShareGlobally', false)
        );

    asUser($this->editor)->patch(route('surveyQuestionTemplates.update', $template),
        array_replace($this->attributes, ['title' => 'T2']))
        ->assertSessionHasNoErrors();

    expect($template->fresh()->title)->toBe('T2');
});

test('question template order fits the unsigned integer column', function (): void {
    asUser($this->editor)->post(route('surveyQuestionTemplates.store'), $this->attributes + ['order' => 4294967296])
        ->assertSessionHasErrors('order');

    expect(SurveyQuestionTemplate::count())->toBe(0);
});

test('unit writers cannot create or move a template outside that unit', function (): void {
    $template = SurveyQuestionTemplate::factory()->for($this->tenant)->create();
    $foreignTenant = Tenant::factory()->create();
    $attributes = array_replace($this->attributes, ['tenant_id' => $foreignTenant->id]);

    asUser($this->editor)->post(route('surveyQuestionTemplates.store'), $attributes)
        ->assertSessionHasErrors('tenant_id');
    asUser($this->editor)->patch(route('surveyQuestionTemplates.update', $template), $attributes)
        ->assertSessionHasErrors('tenant_id');

    expect($template->fresh()->tenant_id)->toBe($this->tenant->id)
        ->and(SurveyQuestionTemplate::query()->whereBelongsTo($foreignTenant)->exists())->toBeFalse();
});

test('shared templates require a global grant to create, update or delete', function (): void {
    $attributes = array_replace($this->attributes, ['tenant_id' => null]);
    $local = SurveyQuestionTemplate::factory()->for($this->tenant)->create();
    $shared = SurveyQuestionTemplate::factory()->create();

    asUser($this->editor)->post(route('surveyQuestionTemplates.store'), $attributes)->assertForbidden();
    asUser($this->editor)->post(route('surveyQuestionTemplates.store'), Arr::except($attributes, 'tenant_id'))->assertForbidden();
    asUser($this->editor)->patch(route('surveyQuestionTemplates.update', $local), $attributes)->assertForbidden();
    asUser($this->editor)->patch(route('surveyQuestionTemplates.update', $shared), $this->attributes)->assertForbidden();
    asUser($this->editor)->delete(route('surveyQuestionTemplates.destroy', $shared))->assertForbidden();

    $globalEditor = makeUser($this->tenant);
    $role = Role::firstOrCreate(['name' => 'Global question bank editor', 'guard_name' => 'web']);
    $role->syncPermissions(['surveys.create.*', 'surveys.update.*', 'surveys.delete.*']);
    $globalEditor->current_duties()->firstOrFail()->assignRole($role);

    asUser($globalEditor)->post(route('surveyQuestionTemplates.store'), $attributes)->assertSessionHasNoErrors();
    asUser($globalEditor)->patch(route('surveyQuestionTemplates.update', $shared), $attributes)->assertSessionHasNoErrors();
    asUser($globalEditor)->delete(route('surveyQuestionTemplates.destroy', $shared))->assertRedirect();
    $this->assertSoftDeleted($shared);
});

test('the bank applies the answer code format for each question type', function (
    SurveyQuestionType $type,
    array $codes,
    ?string $error,
): void {
    $attributes = array_replace($this->attributes, [
        'type' => $type->value,
        'options' => array_map(fn (string $code): array => ['code' => $code, 'label' => ['lt' => 'Variantas']], $codes),
    ]);

    $response = asUser($this->editor)->post(route('surveyQuestionTemplates.store'), $attributes);

    if ($error !== null) {
        $response->assertSessionHasErrors($error);
        expect(SurveyQuestionTemplate::count())->toBe(0);
    } else {
        $response->assertSessionHasNoErrors();
        expect(array_column(SurveyQuestionTemplate::query()->sole()->options, 'code'))->toBe($codes);
    }
})->with([
    'list max length' => [SurveyQuestionType::SingleChoice, ['Ab1234'], 'options.0.code'],
    'list valid' => [SurveyQuestionType::SingleChoice, ['Ab123'], null],
    'multiple choice max length' => [SurveyQuestionType::MultipleChoice, [str_repeat('A', 21)], 'options.0.code'],
    'multiple choice valid' => [SurveyQuestionType::MultipleChoice, [str_repeat('A', 20)], null],
    'invalid characters' => [SurveyQuestionType::MultipleChoice, ['A_1'], 'options.0.code'],
    'duplicate case' => [SurveyQuestionType::SingleChoice, ['A1', 'a1'], 'options.1.code'],
    'empty choices' => [SurveyQuestionType::SingleChoice, [], 'options'],
]);
