<?php

use App\Enums\SurveyScale;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Support\Surveys\SurveyFlow;
use App\Support\Surveys\SurveyResults;

function resultQuestion(string $code, string $type, array $attributes = []): SurveyQuestion
{
    $question = new SurveyQuestion(['title' => $code, 'type' => $type, 'question' => ['lt' => "Klausimas {$code}"], ...$attributes]);
    $question->id = $code;

    return $question;
}

function resultOptions(string ...$codes): array
{
    return array_map(fn (string $code): array => ['code' => $code, 'label' => ['lt' => "Variantas {$code}"]], $codes);
}

function resultFlow(SurveyQuestion ...$questions): SurveyFlow
{
    $section = new SurveySection(['title' => ['lt' => 'Skiltis']]);
    $section->id = 'section';
    $section->setRelation('questions', collect($questions));

    return new SurveyFlow([$section]);
}

function surveyResults(SurveyFlow $flow, array $rows, bool $anonymous = true, string $secret = 'secret'): SurveyResults
{
    return new SurveyResults($flow, array_map(fn (array $row, int $index): array => ['id' => $index + 1, ...$row], $rows, array_keys($rows)), $secret, $anonymous);
}

function resultStatistics(SurveyResults $results, int $index = 0): array
{
    return $results->statistics()[0]['questions'][$index];
}

test('counts a question only among those who were shown it', function (): void {
    $flow = resultFlow(
        resultQuestion('K1', 'yes_no'),
        resultQuestion('K2', 'single_choice', ['options' => resultOptions('A1', 'A2'), 'visible_if' => [
            'match' => 'all', 'rules' => [['question_id' => 'K1', 'operator' => 'is', 'value' => 'Y']],
        ]]),
    );
    // The last row answered K2 before going back and leaving that path.
    $results = surveyResults($flow, [
        ['K1' => 'Y', 'K2' => 'A1'], ['K1' => 'Y', 'K2' => ''], ['K1' => 'N', 'K2' => null], ['K1' => 'N', 'K2' => 'A2'],
    ]);

    expect(resultStatistics($results, 0))->toMatchArray(['shown' => 4, 'answered' => 4])
        ->and(resultStatistics($results, 1))->toMatchArray(['shown' => 2, 'answered' => 1])
        ->and(array_column(resultStatistics($results, 1)['choices'], 'count', 'code'))->toBe(['A1' => 1, 'A2' => 0]);
});

test('no opinion is counted but left out of the average and median', function (): void {
    $scale = [...SurveyScale::Agreement->points(), SurveyScale::options()['no_opinion']];
    $flow = resultFlow(resultQuestion('K1', 'likert_matrix', ['options' => $scale, 'rows' => resultOptions('R1', 'R2')]));
    $question = resultStatistics(surveyResults($flow, [
        ['K1[R1]' => '2', 'K1[R2]' => ''], ['K1[R1]' => '5', 'K1[R2]' => ''], ['K1[R1]' => 'NA', 'K1[R2]' => ''], ['K1[R1]' => '', 'K1[R2]' => ''],
    ]));

    expect($question)->toMatchArray(['shown' => 4, 'answered' => 3])
        ->and($question['rows'][0])->toMatchArray(['answered' => 3, 'average' => 3.5, 'median' => 3.5])
        ->and(array_column($question['rows'][0]['choices'], 'count', 'code'))->toMatchArray(['2' => 1, '5' => 1, 'NA' => 1])
        ->and($question['rows'][1])->toMatchArray(['answered' => 0, 'average' => null, 'median' => null]);
});

test('multiple choice counts boxes, and Other by its text', function (): void {
    $flow = resultFlow(resultQuestion('K1', 'multiple_choice', ['options' => resultOptions('A1', 'A2'), 'has_other' => true]));
    $question = resultStatistics(surveyResults($flow, [
        ['K1[A1]' => 'Y', 'K1[A2]' => 'Y', 'K1[other]' => ''],
        ['K1[A1]' => '', 'K1[A2]' => '', 'K1[other]' => 'Biblioteka'],
        ['K1[A1]' => '', 'K1[A2]' => '', 'K1[other]' => ''],
    ]));

    expect($question)->toMatchArray(['shown' => 3, 'answered' => 2, 'texts' => ['Biblioteka']])
        ->and(array_column($question['choices'], 'count', 'code'))->toBe(['A1' => 1, 'A2' => 1, 'other' => 1]);
});

test('numbers and dates are read from LimeSurvey formats', function (): void {
    $flow = resultFlow(resultQuestion('K1', 'number'), resultQuestion('K2', 'date'));
    $results = surveyResults($flow, [
        ['K1' => '2.5000000000', 'K2' => '2026-11-30 00:00:00'], ['K1' => '4', 'K2' => '2026-11-30'], ['K1' => null, 'K2' => null],
    ]);

    expect(resultStatistics($results, 0))->toMatchArray(['answered' => 2, 'average' => 3.25, 'min' => 2.5, 'max' => 4.0])
        ->and(resultStatistics($results, 0)['choices'])->toHaveCount(2)
        ->and(resultStatistics($results, 1)['choices'])->toBe([['code' => '2026-11-30', 'label' => '2026-11-30', 'count' => 2]]);
});

test('an anonymous response carries no id, time or language and keeps a fixed order unrelated to arrival', function (): void {
    $flow = resultFlow(resultQuestion('K1', 'short_text'));
    $rows = array_map(fn (int $number): array => ['K1' => "Tekstas {$number}", 'submitdate' => '2026-11-30 10:00:00', 'startlanguage' => 'en', 'seed' => '123456'], range(1, 12));
    $order = fn (SurveyResults $results): array => array_map(
        fn (int $position): string => $results->response($position)['sections'][0]['questions'][0]['answers'][0]['value'],
        range(1, 12),
    );
    $anonymous = surveyResults($flow, $rows);

    expect($order($anonymous))->toBe($order(surveyResults($flow, $rows)))
        ->not->toBe(array_column($rows, 'K1'))
        ->not->toBe($order(surveyResults($flow, $rows, secret: 'another')))
        ->and(array_keys($anonymous->response(1)))->toBe(['is_available', 'position', 'total', 'submitted_at', 'sections'])
        ->and($anonymous->response(1)['submitted_at'])->toBeNull()
        ->and(json_encode($anonymous->response(1)))->not->toContain('123456')
        ->and($anonymous->response(0))->toBeNull()
        ->and($anonymous->response(13))->toBeNull()
        ->and(surveyResults($flow, $rows, anonymous: false)->response(1)['submitted_at'])->toBe('2026-11-30 10:00:00');
});

test('texts of one person do not stand in the same place under every question', function (): void {
    $flow = resultFlow(resultQuestion('K1', 'short_text'), resultQuestion('K2', 'long_text'));
    $results = surveyResults($flow, array_map(fn (int $number): array => ['K1' => "A {$number}", 'K2' => "A {$number}"], range(1, 12)));

    expect(resultStatistics($results, 0)['texts'])->not->toBe(resultStatistics($results, 1)['texts']);
});

test('a response shows labels, Other texts and what was skipped', function (): void {
    $flow = resultFlow(
        resultQuestion('K1', 'dropdown', ['options' => resultOptions('A1'), 'has_other' => true]),
        resultQuestion('K2', 'short_text', ['visible_if' => ['match' => 'all', 'rules' => [['question_id' => 'K1', 'operator' => 'is', 'value' => 'A1']]]]),
    );
    $questions = surveyResults($flow, [['K1' => '-oth-', 'K1[other]' => 'mano', 'K2' => 'likęs']])->response(1)['sections'][0]['questions'];

    expect($questions[0])->toMatchArray(['shown' => true, 'answers' => [['label' => __('surveys.results.other'), 'value' => 'mano']]])
        ->and($questions[1])->toMatchArray(['shown' => false, 'answers' => []]);
});

test('lists the columns an export must have', function (): void {
    expect(SurveyResults::expectedColumns(resultFlow(
        resultQuestion('K1', 'multiple_choice', ['options' => resultOptions('A1'), 'has_other' => true]),
        resultQuestion('K2', 'likert_matrix', ['options' => SurveyScale::Agreement->points(), 'rows' => resultOptions('R1')]),
        resultQuestion('K3', 'single_choice', ['options' => resultOptions('A1'), 'has_other' => true]),
        resultQuestion('K4', 'date'),
    )))->toBe(['K1_A1', 'K1_other', 'K2_R1', 'K3', 'K3_other', 'K4']);
});
