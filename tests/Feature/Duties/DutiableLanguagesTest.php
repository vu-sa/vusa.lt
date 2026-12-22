<?php

use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('a term resolves its languages independently of the current locale', function (?array $own, ?array $programme, array $expected): void {
    $term = new Dutiable(['languages' => $own]);
    $term->setRelation('studyPrograms', new Collection([new StudyProgram(['languages' => $programme])]));

    expect($term->effectiveLanguages())->toBe($expected);
})->with([
    'own' => [['lt'], ['en'], ['lt']],
    'inherited' => [null, ['en'], ['en']],
    'mixed' => [['en', 'lt'], null, ['lt', 'en']],
    'nothing stated' => [null, null, ['lt']],
    'programme in another language' => [null, ['other'], ['lt']],
    'programme in English and another language' => [null, ['en', 'other'], ['en']],
    'English mentor in a Lithuanian programme' => [['en'], ['lt'], ['en']],
]);

test('empty language lists are stored as null on terms and programmes', function (): void {
    $programme = StudyProgram::factory()->create(['languages' => []]);
    $term = Dutiable::factory()->withStudyProgram($programme)->create(['languages' => []]);

    expect($programme->fresh()->getRawOriginal('languages'))->toBeNull()
        ->and($term->fresh()->getRawOriginal('languages'))->toBeNull();
});
