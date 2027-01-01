<?php

namespace App\Support\Surveys;

use App\Enums\SurveyQuestionType;
use App\Models\SurveyQuestion;
use LengthException;

final class RelevanceCompiler
{
    public const int MAX_LENGTH = 4000;

    public function __construct(private readonly SurveyFlow $flow) {}

    /** @return array{sections: array<string, string>, questions: array<string, string>} */
    public function compile(): array
    {
        $sections = [];
        $questions = [];

        foreach ($this->flow->sections as $id => $section) {
            $condition = $this->flow->conditions[$id] ?? null;
            $sections[$id] = $this->bounded(match (true) {
                $condition === null => '0',
                $condition['rejoin'] !== null => $sections[$condition['rejoin']],
                $condition['incoming'] === [] => '1',
                default => $this->either(array_map(fn (array $edge): string => $this->edge($edge, $sections), $condition['incoming'])),
            });

            foreach ($section->questions as $question) {
                $questions[$question->id] = $this->bounded($this->question($question));
            }
        }

        return ['sections' => $sections, 'questions' => $questions];
    }

    private function bounded(string $expression): string
    {
        if (strlen($expression) > self::MAX_LENGTH) {
            throw new LengthException('A survey relevance expression exceeds '.self::MAX_LENGTH.' characters.');
        }

        return $expression;
    }

    private function edge(array $edge, array $sections): string
    {
        $predecessor = $sections[$edge['from']];
        if ($edge['codes'] === []) {
            return $predecessor;
        }

        $source = $this->flow->questions[$edge['question_id']];
        $mapped = $this->equalsAny($source->title.'.NAOK', $edge['codes']);

        return $edge['default'] ? $this->both([$predecessor, '(!'.$mapped.')']) : $mapped;
    }

    private function question(SurveyQuestion $question): string
    {
        if ($question->visible_if === null) {
            return '1';
        }

        $rules = array_map($this->rule(...), $question->visible_if['rules']);

        return $question->visible_if['match'] === 'all' ? $this->both($rules) : $this->either($rules);
    }

    private function rule(array $rule): string
    {
        $source = $this->flow->questions[$rule['question_id']];
        $code = $source->title.(isset($rule['row']) ? '_'.$rule['row'] : '');
        $variable = $code.'.NAOK';
        $value = $rule['value'];
        $answered = $this->answered($source, $code);

        return match ($rule['operator']) {
            'answered' => $answered,
            'not_answered' => '(!'.$answered.')',
            'any_of' => $this->equalsAny($variable, $value),
            'includes' => $this->box($code, $value),
            'excludes' => $this->both([$answered, '(!'.$this->box($code, $value).')']),
            'is' => $this->equals($variable, $value, $source->type),
            'is_not' => $this->both([$answered, $this->equals($variable, $value, $source->type, '!=')]),
            'gte' => $this->compare($variable, '>=', $value),
            'lte' => $this->compare($variable, '<=', $value),
            default => throw new \InvalidArgumentException("Unknown rule operator: {$rule['operator']}"),
        };
    }

    private function answered(SurveyQuestion $question, string $code): string
    {
        if ($question->type !== SurveyQuestionType::MultipleChoice) {
            return "(!is_empty({$code}.NAOK))";
        }

        return $this->either(array_map(fn (string $answer): string => $this->box($code, $answer), $question->answerCodes()));
    }

    /** The "Kita" box is a text column, so it counts as ticked once something is written in it. */
    private function box(string $code, string $answer): string
    {
        return $answer === SurveyQuestionType::OTHER_BOX
            ? "(!is_empty({$code}_other.NAOK))"
            : "({$code}_{$answer}.NAOK == \"Y\")";
    }

    private function equals(string $variable, string|int|float $value, SurveyQuestionType $type, string $operator = '=='): string
    {
        return $type->isNumeric()
            ? $this->compare($variable, $operator, $value)
            : "({$variable} {$operator} ".json_encode((string) $value, JSON_THROW_ON_ERROR).')';
    }

    /** "Neturiu nuomonės" is stored as text, which LimeSurvey would otherwise sort after every number. */
    private function compare(string $variable, string $operator, string|int|float $value): string
    {
        return "(is_numeric({$variable}) && {$variable} {$operator} ".json_encode((float) $value, JSON_THROW_ON_ERROR).')';
    }

    /** @param list<string> $values */
    private function equalsAny(string $variable, array $values): string
    {
        return $this->either(array_map(fn (string $value): string => $this->equals($variable, $value, SurveyQuestionType::SingleChoice), $values));
    }

    /** @param list<string> $parts */
    private function both(array $parts): string
    {
        return $this->combine(array_values(array_diff($parts, ['1'])), ' && ', '1');
    }

    /** @param list<string> $parts */
    private function either(array $parts): string
    {
        return in_array('1', $parts, true) ? '1' : $this->combine($parts, ' || ', '0');
    }

    /** @param list<string> $parts */
    private function combine(array $parts, string $operator, string $empty): string
    {
        $parts = array_values(array_unique($parts));

        return match (count($parts)) {
            0 => $empty,
            1 => $parts[0],
            default => '('.implode($operator, $parts).')',
        };
    }
}
