<?php

use App\Models\Activity;
use App\Models\Form;
use App\Models\FormField;
use App\Models\LecturerReview;
use App\Models\QuickLink;
use App\Models\Resource;
use App\Models\StudyProgram;
use App\Models\StudySet;
use App\Models\StudySetCourse;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeAdminUser($this->tenant);
    app()->setLocale('lt');
});

function historyOf(string $type, Model $record): array
{
    return asUser(test()->admin)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => $type, 'subjectId' => $record->getKey()]))
        ->assertOk()
        ->json();
}

test('a change shows in the record\'s history with readable names and values', function (string $type, Closure $create, array $update, array $expected): void {
    $record = $create($this->tenant)->refresh();
    Activity::query()->delete();

    $record->update($update);

    $history = historyOf($type, $record);
    $changes = collect($history['data'])->flatMap(fn (array $entry): array => $entry['changes'])
        ->mapWithKeys(fn (array $change): array => [$change['label'] => $change['new_display']]);

    expect($changes->all())->toEqual($expected)
        ->and($history['meta']['has_related'])->toBeFalse();
})->with([
    'quick link' => ['quick_link', fn (Tenant $tenant) => QuickLink::factory()->for($tenant)->create(['text' => 'Senas', 'is_important' => false]),
        ['text' => 'Naujas', 'is_important' => true], ['Mygtuko tekstas' => 'Naujas', 'Svarbi nuoroda?' => 'Taip']],
    'resource' => ['resource', fn (Tenant $tenant) => Resource::factory()->for($tenant)->create(['capacity' => 1, 'description' => ['lt' => 'Kėdė', 'en' => 'Chair']]),
        ['capacity' => 7, 'description' => ['lt' => 'Kėdė', 'en' => 'Folding chair']], ['Kiekis' => '7', 'Aprašymas (EN)' => 'Folding chair']],
    'study programme' => ['study_program', fn (Tenant $tenant) => StudyProgram::factory()->for($tenant)->create(['degree' => 'BA', 'languages' => ['lt']]),
        ['degree' => 'MA', 'languages' => ['lt', 'en']], ['Laipsnis' => 'Magistras', 'Dėstymo kalba' => 'Lietuvių, Anglų']],
    'study set' => ['study_set', fn (Tenant $tenant) => StudySet::factory()->for($tenant)->create(['name' => ['lt' => 'Senas', 'en' => 'Old'], 'is_visible' => true]),
        ['name' => ['lt' => 'Senas', 'en' => 'New'], 'is_visible' => false], ['Pavadinimas (EN)' => 'New', 'Matomas?' => 'Ne']],
    'form' => ['form', fn (Tenant $tenant) => Form::factory()->for($tenant)->create(['description' => ['lt' => '<p>Sena</p>', 'en' => '<p>Old</p>']]),
        ['description' => ['lt' => '<p>Nauja <strong>forma</strong></p>', 'en' => '<p>Old</p>']], ['Aprašymas (LT)' => 'Nauja forma']],
]);

test('form field changes show in the form\'s history, but renumbering them does not', function (): void {
    $form = Form::factory()->for($this->tenant)->create();
    $field = FormField::factory()->for($form)->create(['label' => ['lt' => 'Vardas', 'en' => 'Name'], 'type' => 'string', 'order' => 0]);
    Activity::query()->delete();

    $field->update(['order' => 3]);
    expect(historyOf('form', $form)['data'])->toBe([]);

    $field->update(['type' => 'number']);
    $history = historyOf('form', $form);

    expect($history['meta']['has_related'])->toBeTrue()
        ->and($history['data'])->toHaveCount(1)
        ->and($history['data'][0]['subject']['label'])->toBe('Vardas')
        ->and($history['data'][0]['changes'][0])->toMatchArray(['label' => 'Tipas', 'old_display' => 'Tekstas', 'new_display' => 'Skaičius']);
});

test('course and review changes show in the study set\'s history, including a course removed in the form', function (): void {
    $studySet = StudySet::factory()->for($this->tenant)->create();
    $course = StudySetCourse::factory()->for($studySet)->create(['name' => ['lt' => 'Etika', 'en' => 'Ethics'], 'semester' => 'autumn']);
    $review = LecturerReview::factory()->for($course, 'course')->create(['lecturer' => ['lt' => 'Jonas Jonaitis', 'en' => 'Jonas Jonaitis']]);
    Activity::query()->delete();

    $course->update(['semester' => 'spring']);
    $review->update(['is_visible' => false]);

    expect(collect(historyOf('study_set', $studySet)['data'])->pluck('changes.0.new_display', 'changes.0.label')->all())
        ->toBe(['Matomas?' => 'Ne', 'Semestras' => 'Pavasario']);

    asUser($this->admin)->patch(route('studySets.update', $studySet), [
        'name' => $studySet->getTranslations('name'),
        'order' => $studySet->order,
        'tenant_id' => $this->tenant->id,
        'courses' => [],
        'reviews' => [],
    ])->assertSessionHasNoErrors();

    $removed = collect(historyOf('study_set', $studySet)['data'])->firstWhere('event', 'deleted');

    expect($removed['subject']['label'] ?? null)->toBe('Etika');
});

test('saving a form or a study set unchanged records nothing', function (): void {
    $form = Form::factory()->for($this->tenant)->create();
    $field = FormField::factory()->for($form)->create(['type' => 'string', 'order' => 0]);
    $studySet = StudySet::factory()->for($this->tenant)->create();
    $course = StudySetCourse::factory()->for($studySet)->create();
    Activity::query()->delete();

    asUser($this->admin)->put(route('forms.update', $form), [
        'name' => $form->getTranslations('name'),
        'description' => $form->getTranslations('description'),
        'path' => $form->getTranslations('path'),
        'publish_time' => $form->publish_time?->toISOString(),
        'tenant_id' => $form->tenant_id,
        'form_fields' => [[
            ...$field->only(['id', 'type', 'subtype', 'options', 'is_required', 'order', 'use_model_options']),
            'label' => $field->getTranslations('label'),
            'description' => $field->getTranslations('description'),
        ]],
    ])->assertSessionHasNoErrors();

    asUser($this->admin)->patch(route('studySets.update', $studySet), [
        ...$studySet->only(['order', 'is_visible', 'tenant_id']),
        'name' => $studySet->getTranslations('name'),
        'description' => $studySet->getTranslations('description'),
        'courses' => [[...$course->only(['id', 'order', 'semester', 'credits', 'is_visible']), 'name' => $course->getTranslations('name')]],
        'reviews' => [],
    ])->assertSessionHasNoErrors();

    expect(Activity::query()->pluck('attribute_changes', 'subject_type')->all())->toBeEmpty();
});
