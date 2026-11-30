<?php

use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Support\Surveys\RelevanceCompiler;
use App\Support\Surveys\RuleEvaluator;
use App\Support\Surveys\SurveyFlow;

function flowQuestion(string $code, string $type = 'S', array $rules = [], string $match = 'all'): SurveyQuestion
{
    $question = new SurveyQuestion([
        'title' => $code,
        'type' => $type,
        'is_required' => $type === 'L',
        'options' => array_map(fn (string $option): array => ['code' => $option, 'label' => ['lt' => $option]], ['A1', 'A2', 'A3']),
        'visible_if' => $rules === [] ? null : ['match' => $match, 'rules' => $rules],
    ]);
    $question->id = $code;

    return $question;
}

function flowSection(string $id, array $questions = [], array $attributes = []): SurveySection
{
    $section = new SurveySection($attributes);
    $section->id = $id;
    $section->setRelation('questions', collect($questions));

    return $section;
}

function flowRule(string $source, string $operator, mixed $value = null): array
{
    return ['question_id' => $source, 'operator' => $operator, 'value' => $value];
}

function exampleSurveyFlow(string $kind): SurveyFlow
{
    $questions = [
        flowQuestion('K5', '5'),
        flowQuestion('K6', 'M'),
        flowQuestion('K7', 'S'),
        flowQuestion('K8', 'S', [flowRule('K1', 'any_of', ['A1', 'A2']), flowRule('K5', 'gte', 4)]),
        flowQuestion('K9', 'S', [flowRule('K2', 'not_answered'), flowRule('K6', 'includes', 'A1')], 'any'),
        flowQuestion('K10', 'S', [flowRule('K2', 'is_not', 'A1'), flowRule('K6', 'excludes', 'A2')]),
        flowQuestion('K11', 'S', [flowRule('K7', 'answered'), flowRule('K5', 'lte', 2)]),
        flowQuestion('K12', 'S', [flowRule('K5', 'is', 5), flowRule('K7', 'not_answered')], 'any'),
        flowQuestion('K13', 'S', [flowRule('K8', 'not_answered')]),
    ];

    if ($kind === 'linear') {
        return new SurveyFlow([
            flowSection('first', [flowQuestion('K1', 'L'), flowQuestion('K2', 'L')]),
            flowSection('last', $questions),
        ]);
    }

    return new SurveyFlow([
        flowSection('first', [flowQuestion('K1', 'L')], [
            'decides_by_question_id' => 'K1',
            'next_section_id' => 'last',
            'branches' => [
                ['code' => 'A1', 'section_id' => null, 'ends' => false],
                ...($kind === 'end' ? [['code' => 'A3', 'section_id' => null, 'ends' => true]] : []),
            ],
        ]),
        flowSection('nested', [flowQuestion('K2', 'L')], [
            'decides_by_question_id' => 'K2',
            'branches' => [['code' => 'A1', 'section_id' => 'rejoin', 'ends' => false]],
        ]),
        flowSection('default', [flowQuestion('K3')]),
        flowSection('rejoin', [flowQuestion('K4')], ['next_section_id' => 'last']),
        flowSection('unreachable', [flowQuestion('K14')]),
        flowSection('last', $questions),
    ]);
}

test('linear sections and nested rejoins reuse the dominating condition', function (): void {
    expect((new RelevanceCompiler(exampleSurveyFlow('linear')))->compile()['sections'])->toBe(['first' => '1', 'last' => '1']);

    $flow = exampleSurveyFlow('rejoin');
    $expected = '(K1.NAOK == "A1")';
    expect($flow->reachableSections())->toBe(['first', 'nested', 'default', 'rejoin', 'last'])
        ->and((new RelevanceCompiler($flow))->compile()['sections'])->toBe([
            'first' => '1',
            'nested' => $expected,
            'default' => '('.$expected.' && (!(K2.NAOK == "A1")))',
            'rejoin' => $expected,
            'unreachable' => '0',
            'last' => '1',
        ]);
});

test('an end branch prevents a rejoin from becoming unconditional', function (): void {
    $compiled = (new RelevanceCompiler(exampleSurveyFlow('end')))->compile();

    expect($compiled['sections']['last'])->toBe('((!((K1.NAOK == "A1") || (K1.NAOK == "A3"))) || (K1.NAOK == "A1"))');
});

test('an exhaustive decision leaves no default destination reachable', function (): void {
    $first = flowSection('first', [flowQuestion('K1', 'L')], [
        'decides_by_question_id' => 'K1',
        'branches' => [
            ['code' => 'A1', 'section_id' => 'last', 'ends' => false],
            ['code' => 'A2', 'section_id' => 'last', 'ends' => false],
            ['code' => 'A3', 'section_id' => null, 'ends' => true],
        ],
    ]);
    $flow = new SurveyFlow([$first, flowSection('default'), flowSection('last')]);

    expect($flow->reachableSections())->toBe(['first', 'last'])
        ->and((new RelevanceCompiler($flow))->compile()['sections']['last'])->toBe('((K1.NAOK == "A1") || (K1.NAOK == "A2"))');
});

test('question relevance uses checkbox columns, answered guards, numeric guards and row columns', function (): void {
    $rowRule = flowRule('K2', 'is_not', 'A1') + ['row' => 'R1'];
    $flow = new SurveyFlow([flowSection('first', [
        flowQuestion('K1', 'M'),
        flowQuestion('K2', 'L'),
        flowQuestion('K3', '5'),
        flowQuestion('K4', 'S', [flowRule('K1', 'excludes', 'A1')]),
        flowQuestion('K5', 'S', [$rowRule]),
        flowQuestion('K6', 'S', [flowRule('K3', 'gte', 4)]),
    ])]);

    expect((new RelevanceCompiler($flow))->compile()['questions'])->toBe([
        'K1' => '1',
        'K2' => '1',
        'K3' => '1',
        'K4' => '(((K1_A1.NAOK == "Y") || (K1_A2.NAOK == "Y") || (K1_A3.NAOK == "Y")) && (K1_A1.NAOK != "Y"))',
        'K5' => '((!is_empty(K2_R1.NAOK)) && (K2_R1.NAOK != "A1"))',
        'K6' => '(is_numeric(K3.NAOK) && K3.NAOK >= 4)',
    ]);
});

final class SurveyExpressionInterpreter
{
    private array $tokens;

    private int $position = 0;

    public function __construct(string $expression, private readonly array $answers)
    {
        preg_match_all('/"[A-Za-z0-9]+"|[A-Za-z][A-Za-z0-9_]*\.NAOK|is_empty|is_numeric|&&|\|\||==|!=|>=|<=|[!()0-9]/', $expression, $matches);
        $this->tokens = $matches[0];
    }

    public function evaluate(): bool
    {
        $result = $this->parseOr();
        expect($this->position)->toBe(count($this->tokens));

        return $result;
    }

    private function parseOr(): bool
    {
        $result = $this->parseAnd();
        while ($this->take('||')) {
            $right = $this->parseAnd();
            $result = $result || $right;
        }

        return $result;
    }

    private function parseAnd(): bool
    {
        $result = $this->parseAtom();
        while ($this->take('&&')) {
            $right = $this->parseAtom();
            $result = $result && $right;
        }

        return $result;
    }

    private function parseAtom(): bool
    {
        if ($this->take('!')) {
            return ! $this->parseAtom();
        }

        if ($this->take('(')) {
            $group = $this->parseOr();
            expect($this->take(')'))->toBeTrue();

            return $group;
        }

        $token = $this->tokens[$this->position++];
        if ($token === '0' || $token === '1') {
            return $token === '1';
        }

        if (in_array($token, ['is_empty', 'is_numeric'], true)) {
            expect($this->take('('))->toBeTrue();
            $value = $this->answer($this->tokens[$this->position++]);
            expect($this->take(')'))->toBeTrue();

            return $token === 'is_empty' ? $value === '' : is_numeric($value);
        }

        $answer = $this->answer($token);
        $operator = $this->tokens[$this->position++];
        $literal = $this->tokens[$this->position++];
        $equal = str_starts_with($literal, '"') ? $answer === trim($literal, '"') : is_numeric($answer) && (float) $answer === (float) $literal;

        return match ($operator) {
            '==' => $equal,
            '!=' => ! $equal,
            '>=' => (float) $answer >= (float) $literal,
            '<=' => (float) $answer <= (float) $literal,
        };
    }

    private function answer(string $variable): string
    {
        return (string) ($this->answers[str_replace('.NAOK', '', $variable)] ?? '');
    }

    private function take(string $token): bool
    {
        if (($this->tokens[$this->position] ?? null) !== $token) {
            return false;
        }

        $this->position++;

        return true;
    }
}

test('the evaluator and independently interpreted relevance agree over answer combinations', function (string $kind): void {
    $flow = exampleSurveyFlow($kind);
    $compiled = (new RelevanceCompiler($flow))->compile();
    $evaluator = new RuleEvaluator($flow);

    foreach (['A1', 'A2', 'A3'] as $route) {
        foreach (['A1', 'A2', 'A3'] as $nestedRoute) {
            foreach ([null, 1, 2, 3, 4, 5] as $rating) {
                foreach (['', '0', 'text'] as $text) {
                    foreach ([['', ''], ['Y', ''], ['', 'Y'], ['Y', 'Y']] as [$firstBox, $secondBox]) {
                        $response = [
                            'K1' => $route, 'K2' => $nestedRoute, 'K5' => $rating, 'K7' => $text,
                            'K6_A1' => $firstBox, 'K6_A2' => $secondBox, 'K8' => 'earlier answer',
                        ];
                        $sections = [];
                        $questions = [];
                        $answers = [];

                        foreach ($flow->sections as $section) {
                            if (! (new SurveyExpressionInterpreter($compiled['sections'][$section->id], $answers))->evaluate()) {
                                continue;
                            }

                            $sections[] = $section->id;
                            foreach ($section->questions as $question) {
                                if ((new SurveyExpressionInterpreter($compiled['questions'][$question->id], $answers))->evaluate()) {
                                    $questions[] = $question->id;
                                    $answers[$question->title] = $response[$question->title] ?? null;
                                    foreach ($question->normalizedOptions() as $option) {
                                        $column = $question->title.'_'.$option['code'];
                                        $answers[$column] = $response[$column] ?? null;
                                    }
                                }
                            }
                        }

                        expect($evaluator->shown($response))->toBe(['sections' => $sections, 'questions' => $questions]);
                    }
                }
            }
        }
    }
})->with(['linear', 'rejoin', 'end']);
