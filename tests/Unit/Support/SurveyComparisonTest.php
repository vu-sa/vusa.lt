<?php

use App\Support\Surveys\SurveyComparison;
use App\Support\Surveys\SurveyTree;

function comparisonQuestion(string $key, array $fields = []): array
{
    return [
        'key' => $key, 'title' => strtoupper($key), 'type' => 'short_text',
        'question' => ['lt' => "Klausimas {$key}", 'en' => ''], 'help' => null, 'options' => null, 'rows' => null,
        'has_other' => false, 'number_min' => null, 'number_max' => null, 'is_integer' => false, 'is_required' => false,
        'visible_if' => null, ...$fields,
    ];
}

function comparisonSection(string $key, array $questions, array $fields = []): array
{
    return [
        'key' => $key, 'title' => ['lt' => "Skiltis {$key}", 'en' => ''], 'intro' => null, 'next' => ['type' => 'next'],
        'decides_by' => null, 'branches' => [], 'questions' => $questions, ...$fields,
    ];
}

function comparisonOptions(string ...$labels): array
{
    return array_map(fn (string $label, int $index): array => ['code' => 'A'.($index + 1), 'label' => ['lt' => $label]], $labels, array_keys($labels));
}

/** A survey holding an untouched copy of the version, with its own row ids. */
function copiedSections(array $tree, string $version, string $prefix = 's-'): array
{
    $id = fn (?string $key): ?string => $key === null ? null : $prefix.$key;
    $to = fn (array $to): array => isset($to['key']) ? [...$to, 'key' => $id($to['key'])] : $to;

    return array_map(fn (array $section): array => [
        ...$section,
        'key' => $id($section['key']),
        'next' => $to($section['next']),
        'decides_by' => $id($section['decides_by']),
        'branches' => array_map(fn (array $branch): array => [...$branch, 'to' => $to($branch['to'])], $section['branches']),
        'link' => ['version_id' => $version, 'key' => $section['key']],
        'questions' => array_map(fn (array $question): array => [
            ...$question,
            'key' => $id($question['key']),
            'link' => ['version_id' => $version, 'key' => $question['key']],
            'visible_if' => $question['visible_if'] === null ? null : [
                ...$question['visible_if'],
                'rules' => array_map(fn (array $rule): array => [...$rule, 'question' => $id($rule['question'])], $question['visible_if']['rules']),
            ],
        ], $section['questions']),
    ], $tree);
}

const COMPARISON_SETTINGS = ['description' => ['lt' => 'Aprašas'], 'welcome_text' => null, 'is_anonymous' => true];

function compareSurvey(array $sections, array $versions, ?string $surveyVersion = null, array $settings = COMPARISON_SETTINGS): array
{
    return (new SurveyComparison(
        SurveyTree::fromArray(['settings' => $settings, 'sections' => array_map(fn (array $section): array => [
            'link' => null, ...$section,
            'questions' => array_map(fn (array $question): array => ['link' => null, ...$question], $section['questions']),
        ], $sections)]),
        array_map(fn (array $tree): array => [
            'tree' => SurveyTree::fromArray(['settings' => COMPARISON_SETTINGS, 'sections' => $tree]),
            'name' => ['lt' => 'Šablonas', 'en' => ''], 'number' => 1,
        ], $versions),
        $surveyVersion,
    ))->result() ?? [];
}

function comparisonTree(): array
{
    return [
        comparisonSection('a', [
            comparisonQuestion('q1', ['type' => 'single_choice', 'is_required' => true, 'options' => comparisonOptions('Taip', 'Ne')]),
            comparisonQuestion('q2', ['visible_if' => ['match' => 'all', 'rules' => [['question' => 'q1', 'row' => null, 'operator' => 'is', 'value' => 'A1']]]]),
            comparisonQuestion('q3'),
        ], ['decides_by' => 'q1', 'branches' => [['code' => 'A2', 'to' => ['type' => 'section', 'key' => 'c']]]]),
        comparisonSection('b', [comparisonQuestion('q4')]),
        comparisonSection('c', [comparisonQuestion('q5')], ['next' => ['type' => 'end']]),
    ];
}

function comparisonRows(array $result): array
{
    $rows = [];
    foreach ($result['sections'] as $section) {
        foreach ($section['questions'] as $question) {
            $rows[$question['text']['lt']] = $question;
        }
    }

    return $rows;
}

test('an untouched copy has no changes, whatever its ids are', function (): void {
    $result = compareSurvey(copiedSections(comparisonTree(), 'v'), ['v' => comparisonTree()], 'v');

    expect($result['counts'])->toBe([
        'questions' => ['changed' => 0, 'added' => 0, 'removed' => 0, 'moved' => 0],
        'sections' => ['changed' => 0, 'added' => 0, 'removed' => 0, 'moved' => 0],
        'settings' => 0,
    ])->and(array_unique(array_column($result['sections'], 'status')))->toBe(['same']);
});

test('a survey without templates has nothing to compare', function (): void {
    expect(compareSurvey([comparisonSection('x', [comparisonQuestion('q')])], []))->toBe([]);
});

test('every edited part of a question is named with both texts', function (array $edit, string $part, array $old, array $new): void {
    $sections = copiedSections(comparisonTree(), 'v');
    $sections[0]['questions'][0] = [...$sections[0]['questions'][0], ...$edit];
    $row = compareSurvey($sections, ['v' => comparisonTree()], 'v')['sections'][0]['questions'][0];

    expect($row['status'])->toBe('changed')
        ->and($row['changes'])->toContain(['part' => $part, 'status' => 'changed', 'old' => $old, 'new' => $new]);
})->with([
    'text' => [['question' => ['lt' => 'Kitas', 'en' => '']], 'question', ['lt' => 'Klausimas q1', 'en' => ''], ['lt' => 'Kitas', 'en' => '']],
    'only English' => [['question' => ['lt' => 'Klausimas q1', 'en' => 'Question']], 'question', ['lt' => 'Klausimas q1', 'en' => ''], ['lt' => 'Klausimas q1', 'en' => 'Question']],
    'help' => [['help' => ['lt' => 'Pagalba']], 'help', ['lt' => '', 'en' => ''], ['lt' => 'Pagalba', 'en' => '']],
    'required' => [['is_required' => false], 'is_required', ['lt' => 'Taip', 'en' => 'Yes'], ['lt' => 'Ne', 'en' => 'No']],
    'Other' => [['has_other' => true], 'has_other', ['lt' => 'Ne', 'en' => 'No'], ['lt' => 'Taip', 'en' => 'Yes']],
    'answer text' => [['options' => comparisonOptions('Taip', 'Niekada')], 'option', ['lt' => 'Ne', 'en' => ''], ['lt' => 'Niekada', 'en' => '']],
    'answer order' => [['options' => array_reverse(comparisonOptions('Taip', 'Ne'))], 'option_order', ['lt' => 'Taip, Ne', 'en' => 'Taip, Ne'], ['lt' => 'Ne, Taip', 'en' => 'Ne, Taip']],
    'type' => [['type' => 'dropdown'], 'type', ['lt' => 'Vienas pasirinkimas', 'en' => 'Single choice'], ['lt' => 'Išskleidžiamas sąrašas', 'en' => 'Dropdown']],
]);

test('answers added and removed are listed, and a retyped code alone is no change', function (): void {
    $sections = copiedSections(comparisonTree(), 'v');
    $sections[1]['questions'][0] = [...$sections[1]['questions'][0], 'type' => 'multiple_choice'];
    $sections[0]['questions'][0]['options'] = [['code' => 'B9', 'label' => ['lt' => 'Taip']], ['code' => 'C1', 'label' => ['lt' => 'Gal']]];
    $changes = collect(compareSurvey($sections, ['v' => comparisonTree()], 'v')['sections'][0]['questions'][0]['changes'])->where('part', 'option')->values();

    expect($changes->all())->toBe([
        ['part' => 'option', 'status' => 'removed', 'old' => ['lt' => 'Ne', 'en' => ''], 'new' => null],
        ['part' => 'option', 'status' => 'added', 'old' => null, 'new' => ['lt' => 'Gal', 'en' => '']],
    ]);
});

test('limits are compared as numbers', function (): void {
    $tree = [comparisonSection('a', [comparisonQuestion('q', ['type' => 'number', 'number_min' => 1])])];
    $sections = copiedSections($tree, 'v');
    $sections[0]['questions'][0] = [...$sections[0]['questions'][0], 'number_min' => 1.0, 'number_max' => 2.5];

    expect(compareSurvey($sections, ['v' => $tree], 'v')['sections'][0]['questions'][0]['changes'])->toBe([
        ['part' => 'number_max', 'status' => 'changed', 'old' => ['lt' => '', 'en' => ''], 'new' => ['lt' => '2,5', 'en' => '2.5']],
    ]);
});

test('a changed condition and a changed path are described in words', function (): void {
    $sections = copiedSections(comparisonTree(), 'v');
    $sections[0]['questions'][1]['visible_if']['rules'][0]['value'] = 'A2';
    $sections[0]['branches'][0]['to'] = ['type' => 'end'];
    $section = compareSurvey($sections, ['v' => comparisonTree()], 'v')['sections'][0];

    expect($section['changes'][0]['part'])->toBe('path')
        ->and($section['changes'][0]['old']['lt'])->toContain('„Ne“ → Skiltis c')
        ->and($section['changes'][0]['new']['lt'])->toContain('apklausos pabaiga')
        ->and($section['questions'][1]['changes'][0]['old']['lt'])->toContain('„Klausimas q1“ yra Taip')
        ->and($section['questions'][1]['changes'][0]['new']['lt'])->toContain('„Klausimas q1“ yra Ne');
});

test('added, removed and moved questions are told apart', function (): void {
    $sections = copiedSections(comparisonTree(), 'v');
    [$moved] = array_splice($sections[0]['questions'], 2, 1);
    $sections[1]['questions'] = [comparisonQuestion('new'), $moved];
    $result = compareSurvey($sections, ['v' => comparisonTree()], 'v');
    $rows = comparisonRows($result);

    expect($rows['Klausimas q3'])->toMatchArray(['status' => 'same', 'is_moved' => true])
        ->and($rows['Klausimas new'])->toMatchArray(['status' => 'added', 'is_moved' => false, 'source' => null])
        ->and($rows['Klausimas q4'])->toMatchArray(['status' => 'removed', 'id' => null])
        ->and($result['counts']['questions'])->toBe(['changed' => 0, 'added' => 1, 'removed' => 1, 'moved' => 1]);
});

test('swapping two questions moves one of them, not both', function (): void {
    $sections = copiedSections(comparisonTree(), 'v');
    $sections[0]['questions'] = [$sections[0]['questions'][1], $sections[0]['questions'][0], $sections[0]['questions'][2]];

    expect(compareSurvey($sections, ['v' => comparisonTree()], 'v')['counts']['questions'])->toMatchArray(['moved' => 1, 'removed' => 0]);
});

test('a removed section appears where it was, without questions that moved elsewhere', function (): void {
    $sections = copiedSections(comparisonTree(), 'v');
    $sections[2]['questions'][] = $sections[1]['questions'][0];
    array_splice($sections, 1, 1);
    $result = compareSurvey($sections, ['v' => comparisonTree()], 'v');

    expect(array_column($result['sections'], 'status'))->toBe(['same', 'removed', 'same'])
        ->and($result['sections'][1]['questions'])->toBe([])
        ->and(comparisonRows($result)['Klausimas q4']['is_moved'])->toBeTrue();
});

test('a section from another template is added, and compared with its own source', function (): void {
    $other = [comparisonSection('x', [comparisonQuestion('x1'), comparisonQuestion('x2')])];
    $extra = copiedSections($other, 'w');
    $extra[0]['questions'][0]['question'] = ['lt' => 'Pakeistas', 'en' => ''];
    array_splice($extra[0]['questions'], 1, 1);
    $result = compareSurvey([...copiedSections(comparisonTree(), 'v'), ...$extra], ['v' => comparisonTree(), 'w' => $other], 'v');

    expect($result['sections'][3])->toMatchArray(['status' => 'added', 'source' => ['name' => ['lt' => 'Šablonas', 'en' => ''], 'number' => 1]])
        ->and(array_column($result['sections'][3]['questions'], 'status'))->toBe(['changed', 'removed']);
});

test('the same section template used twice is compared separately', function (): void {
    $tree = [comparisonSection('x', [comparisonQuestion('x1'), comparisonQuestion('x2')])];
    $first = copiedSections($tree, 'w', 'one-');
    $second = copiedSections($tree, 'w', 'two-');
    array_splice($second[0]['questions'], 0, 1);
    $result = compareSurvey([...$first, ...$second], ['w' => $tree]);

    expect(array_column($result['sections'][0]['questions'], 'status'))->toBe(['same', 'same'])
        ->and(array_column($result['sections'][1]['questions'], 'status'))->toBe(['removed', 'same']);
});

test('a question from a template in an ordinary survey is compared, its neighbours are the author\'s own', function (): void {
    $tree = [comparisonSection('wrapper', [comparisonQuestion('q')])];
    $linked = [...copiedSections($tree, 'w')[0]['questions'][0], 'is_required' => true];
    $result = compareSurvey([comparisonSection('mine', [$linked, comparisonQuestion('own')])], ['w' => $tree]);

    expect(array_column($result['sections'][0]['questions'], 'status'))->toBe(['changed', 'own'])
        ->and($result['sections'][0]['status'])->toBe('own')
        ->and($result['counts']['questions'])->toBe(['changed' => 1, 'added' => 0, 'removed' => 0, 'moved' => 0]);
});

test('anonymity switched off is called out', function (): void {
    $result = compareSurvey(copiedSections(comparisonTree(), 'v'), ['v' => comparisonTree()], 'v', [...COMPARISON_SETTINGS, 'is_anonymous' => false, 'description' => ['lt' => 'Kitas']]);

    expect($result['is_anonymity_removed'])->toBeTrue()
        ->and(array_column($result['settings'], 'part'))->toBe(['description', 'is_anonymous'])
        ->and($result['counts']['settings'])->toBe(2);
});
