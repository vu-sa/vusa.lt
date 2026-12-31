<?php

namespace App\Support\Surveys;

use App\Enums\SurveyQuestionType;
use App\Models\SurveyQuestion;

final class RuleEvaluator
{
    public function __construct(private readonly SurveyFlow $flow) {}

    /**
     * @param  array<string, string|int|float|null>  $response  Question codes and LimeSurvey checkbox or row columns.
     * @return array{sections: list<string>, questions: list<string>} IDs in document order.
     */
    public function shown(array $response): array
    {
        $sections = [];
        $questions = [];
        $answers = [];

        foreach ($this->flow->sections as $id => $section) {
            $condition = $this->flow->conditions[$id] ?? null;
            $sections[$id] = match (true) {
                $condition === null => false,
                $condition['rejoin'] !== null => $sections[$condition['rejoin']],
                $condition['incoming'] === [] => true,
                default => array_any($condition['incoming'], fn (array $edge): bool => $this->edge($edge, $sections, $answers)),
            };

            if (! $sections[$id]) {
                continue;
            }

            foreach ($section->questions as $question) {
                if ($this->visible($question, $answers)) {
                    $questions[] = $question->id;
                    $answers[$question->id] = $response;
                }
            }
        }

        return ['sections' => array_keys(array_filter($sections)), 'questions' => $questions];
    }

    private function edge(array $edge, array $sections, array $answers): bool
    {
        if ($edge['codes'] === []) {
            return $sections[$edge['from']];
        }

        $id = $edge['question_id'];
        $question = $this->flow->questions[$id];
        $matched = in_array((string) ($answers[$id][$question->title] ?? ''), $edge['codes'], true);

        return $edge['default'] ? $sections[$edge['from']] && ! $matched : $matched;
    }

    private function visible(SurveyQuestion $question, array $answers): bool
    {
        $visibility = $question->visible_if;
        if ($visibility === null) {
            return true;
        }

        $matches = fn (array $rule): bool => $this->matches($rule, $answers[$rule['question_id']] ?? []);

        return $visibility['match'] === 'all' ? array_all($visibility['rules'], $matches) : array_any($visibility['rules'], $matches);
    }

    private function matches(array $rule, array $answers): bool
    {
        $question = $this->flow->questions[$rule['question_id']];
        $code = $question->title.(isset($rule['row']) ? '_'.$rule['row'] : '');
        $answer = (string) ($answers[$code] ?? '');
        $value = $rule['value'];
        $answered = $question->type === SurveyQuestionType::MultipleChoice
            ? array_any($question->answerCodes(), fn (string $box): bool => $this->ticked($answers, $code, $box))
            : $answer !== '';

        return match ($rule['operator']) {
            'answered' => $answered,
            'not_answered' => ! $answered,
            'is' => $this->equals($question->type, $answer, $value),
            'is_not' => $answered && ! $this->equals($question->type, $answer, $value),
            'any_of' => in_array($answer, $value, true),
            'includes' => $this->ticked($answers, $code, $value),
            'excludes' => $answered && ! $this->ticked($answers, $code, $value),
            'gte' => is_numeric($answer) && (float) $answer >= (float) $value,
            'lte' => is_numeric($answer) && (float) $answer <= (float) $value,
            default => false,
        };
    }

    private function ticked(array $answers, string $code, string $box): bool
    {
        $answer = (string) ($answers["{$code}_{$box}"] ?? '');

        return $box === SurveyQuestionType::OTHER_BOX ? $answer !== '' : $answer === 'Y';
    }

    private function equals(SurveyQuestionType $type, string $answer, string|int|float $value): bool
    {
        return $type->isNumeric()
            ? is_numeric($answer) && (float) $answer === (float) $value
            : $answer === (string) $value;
    }
}
