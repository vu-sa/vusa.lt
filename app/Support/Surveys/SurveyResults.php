<?php

namespace App\Support\Surveys;

use App\Enums\SurveyQuestionType;
use App\Models\SurveyQuestion;

/**
 * Turns exported responses into what the results tab shows. Pure: it neither fetches nor keeps anything.
 *
 * @phpstan-type Choice array{code: string, label: string, count: int}
 * @phpstan-type Summary array{answered: int, choices: list<Choice>, average: float|null, median: float|null}
 */
final class SurveyResults
{
    /** The rest are read one response at a time, so one page never carries thousands of texts. */
    public const int TEXT_LIMIT = 200;

    private const int DISTINCT_NUMBERS = 15;

    /** @var list<array{id: string, columns: array<string, string>, questions: array<string, true>, submitted_at: string|null}> */
    private readonly array $responses;

    /**
     * @param  list<array<string, mixed>>  $rows  As exported by LimeSurvey, completed responses only.
     * @param  string  $secret  Keeps the shuffled order from being recomputed from LimeSurvey's ids.
     */
    public function __construct(private readonly SurveyFlow $flow, array $rows, private readonly string $secret, private readonly bool $isAnonymous)
    {
        $evaluator = new RuleEvaluator($flow);
        $responses = array_map(function (array $row) use ($evaluator): array {
            $columns = [];
            foreach ($row as $column => $value) {
                $columns[self::column((string) $column)] = trim((string) $value);
            }

            return [
                'id' => (string) ($row['id'] ?? ''),
                'columns' => $columns,
                'questions' => array_fill_keys($evaluator->shown($columns)['questions'], true),
                'submitted_at' => $this->isAnonymous ? null : ($row['submitdate'] ?? null),
            ];
        }, $rows);

        $this->responses = $this->isAnonymous ? $this->shuffled($responses, 'responses') : $responses;
    }

    /**
     * The columns an export must have; a missing one means the survey was changed in LimeSurvey.
     *
     * @return list<string>
     */
    public static function expectedColumns(SurveyFlow $flow): array
    {
        $columns = [];
        foreach ($flow->questions as $question) {
            $columns = [...$columns, ...match (true) {
                $question->type === SurveyQuestionType::MultipleChoice => array_map(fn (string $code): string => "{$question->title}_{$code}", $question->answerCodes()),
                $question->type->hasRows() => array_map(fn (array $row): string => "{$question->title}_{$row['code']}", $question->normalizedRows()),
                $question->has_other => [$question->title, "{$question->title}_other"],
                default => [$question->title],
            }];
        }

        return $columns;
    }

    /**
     * Columns that hold one of a known set of answers.
     *
     * @return array<string, list<string>>
     */
    public static function allowedAnswers(SurveyFlow $flow): array
    {
        $allowed = [];
        foreach ($flow->questions as $question) {
            $codes = $question->answerCodes();
            if ($codes === []) {
                continue;
            }

            if ($question->type === SurveyQuestionType::MultipleChoice) {
                foreach ($question->normalizedOptions() as $option) {
                    $allowed["{$question->title}_{$option['code']}"] = ['Y'];
                }
            } elseif ($question->type->hasRows()) {
                foreach ($question->normalizedRows() as $row) {
                    $allowed["{$question->title}_{$row['code']}"] = $codes;
                }
            } else {
                $allowed[$question->title] = $codes;
            }
        }

        return $allowed;
    }

    /** `K2[A1]` in the export is `K2_A1` in conditions. */
    public static function column(string $exported): string
    {
        return preg_replace('/\A(\w+)\[(\w+)\]\z/', '$1_$2', $exported) ?? $exported;
    }

    public function count(): int
    {
        return count($this->responses);
    }

    /**
     * @return list<array{id: string, title: string, questions: list<array{id: string, code: string, type: SurveyQuestionType, text: string, shown: int, answered: int, choices: list<Choice>, average: float|null, median: float|null, min: float|null, max: float|null, rows: list<array{code: string, label: string, answered: int, choices: list<Choice>, average: float|null, median: float|null}>, texts: list<string>, text_total: int}>}>
     */
    public function statistics(): array
    {
        $sections = [];
        foreach ($this->flow->sections as $section) {
            $sections[] = [
                'id' => $section->id,
                'title' => self::text($section->getTranslations('title')),
                'questions' => $section->questions->map(fn (SurveyQuestion $question): array => $this->question($question))->values()->all(),
            ];
        }

        return $sections;
    }

    /**
     * @return array{is_available: true, position: int, total: int, submitted_at: string|null, sections: list<array{id: string, title: string, questions: list<array{id: string, code: string, text: string, shown: bool, answers: list<array{label: string|null, value: string}>}>}>}|null
     */
    public function response(int $position): ?array
    {
        $response = $this->responses[$position - 1] ?? null;
        if ($response === null) {
            return null;
        }

        $sections = [];
        foreach ($this->flow->sections as $section) {
            $sections[] = [
                'id' => $section->id,
                'title' => self::text($section->getTranslations('title')),
                'questions' => $section->questions->map(function (SurveyQuestion $question) use ($response): array {
                    $shown = isset($response['questions'][$question->id]);

                    return [
                        'id' => $question->id,
                        'code' => $question->title,
                        'text' => self::text($question->getTranslations('question')),
                        'shown' => $shown,
                        'answers' => $shown ? $this->answers($question, $response['columns']) : [],
                    ];
                })->values()->all(),
            ];
        }

        return [
            'is_available' => true,
            'position' => $position,
            'total' => $this->count(),
            'submitted_at' => $response['submitted_at'],
            'sections' => $sections,
        ];
    }

    private function question(SurveyQuestion $question): array
    {
        $shown = array_values(array_filter($this->responses, fn (array $response): bool => isset($response['questions'][$question->id])));
        $columns = array_column($shown, 'columns');
        $summary = $this->summary($question, array_column($columns, $question->title));
        $rows = [];
        $answered = $summary['answered'];

        if ($question->type === SurveyQuestionType::MultipleChoice) {
            [$answered, $summary['choices']] = $this->boxes($question, $columns);
        }

        foreach ($question->normalizedRows() as $row) {
            $rows[] = ['code' => $row['code'], 'label' => self::text($row['label']), ...$this->summary($question, array_column($columns, "{$question->title}_{$row['code']}"))];
        }

        if ($question->type->hasRows()) {
            $answered = count(array_filter($columns, fn (array $answers): bool => array_any(
                $question->normalizedRows(),
                fn (array $row): bool => ($answers["{$question->title}_{$row['code']}"] ?? '') !== '',
            )));
        }

        $numbers = $question->type === SurveyQuestionType::Number ? $this->numbers(array_column($columns, $question->title)) : [];
        $texts = $this->texts($question, $columns);

        return [
            'id' => $question->id,
            'code' => $question->title,
            'type' => $question->type,
            'text' => self::text($question->getTranslations('question')),
            'shown' => count($shown),
            'answered' => $answered,
            'choices' => $summary['choices'],
            'average' => $summary['average'],
            'median' => $summary['median'],
            'min' => $numbers === [] ? null : min($numbers),
            'max' => $numbers === [] ? null : max($numbers),
            'rows' => $rows,
            'texts' => array_slice($texts, 0, self::TEXT_LIMIT),
            'text_total' => count($texts),
        ];
    }

    /**
     * @param  list<string>  $answers
     * @return Summary
     */
    private function summary(SurveyQuestion $question, array $answers): array
    {
        $answers = array_values(array_filter($answers, fn (string $answer): bool => $answer !== ''));
        $isMeasured = $question->type->isNumeric() || $question->type->hasScale();
        $numbers = $isMeasured ? $this->numbers($answers) : [];

        return [
            'answered' => count($answers),
            'choices' => $this->choices($question, $answers),
            'average' => $numbers === [] ? null : round(array_sum($numbers) / count($numbers), 2),
            'median' => $this->median($numbers),
        ];
    }

    /**
     * @param  list<string>  $answers
     * @return list<Choice>
     */
    private function choices(SurveyQuestion $question, array $answers): array
    {
        $codes = $question->answerCodes();

        if ($question->type === SurveyQuestionType::MultipleChoice) {
            return [];
        }

        if (in_array($question->type, [SurveyQuestionType::Number, SurveyQuestionType::Date], true)) {
            $answers = $question->type === SurveyQuestionType::Date
                ? array_map(fn (string $answer): string => substr($answer, 0, 10), $answers)
                : array_map(strval(...), $this->numbers($answers));
            $codes = array_values(array_unique($answers));
            sort($codes, $question->type === SurveyQuestionType::Date ? SORT_STRING : SORT_NUMERIC);

            if ($question->type === SurveyQuestionType::Number && count($codes) > self::DISTINCT_NUMBERS) {
                return [];
            }
        }

        $counts = array_count_values($answers);

        return array_map(fn (int|string $code): array => [
            'code' => (string) $code,
            'label' => $this->label($question, (string) $code),
            'count' => $counts[$code] ?? 0,
        ], $codes);
    }

    /**
     * @param  list<array<string, string>>  $columns
     * @return array{int, list<Choice>}
     */
    private function boxes(SurveyQuestion $question, array $columns): array
    {
        $choices = array_map(fn (string $code): array => [
            'code' => $code,
            'label' => $this->label($question, $code),
            'count' => count(array_filter($columns, fn (array $answers): bool => $this->ticked($question, $code, $answers))),
        ], $question->answerCodes());

        $answered = count(array_filter($columns, fn (array $answers): bool => array_any(
            $question->answerCodes(),
            fn (string $code): bool => $this->ticked($question, $code, $answers),
        )));

        return [$answered, $choices];
    }

    /** @param array<string, string> $answers */
    private function ticked(SurveyQuestion $question, string $code, array $answers): bool
    {
        $answer = $answers["{$question->title}_{$code}"] ?? '';

        return $code === SurveyQuestionType::OTHER_BOX ? $answer !== '' : $answer === 'Y';
    }

    /**
     * Each question gets its own order, so texts of one person cannot be lined up.
     *
     * @param  list<array<string, string>>  $columns
     * @return list<string>
     */
    private function texts(SurveyQuestion $question, array $columns): array
    {
        $column = match (true) {
            in_array($question->type, [SurveyQuestionType::ShortText, SurveyQuestionType::LongText], true) => $question->title,
            $question->has_other => "{$question->title}_other",
            default => null,
        };

        if ($column === null) {
            return [];
        }

        $texts = array_values(array_filter(array_column($columns, $column), fn (string $text): bool => $text !== ''));
        sort($texts);

        return array_column($this->shuffled(
            array_map(fn (string $text, int $index): array => ['id' => "{$index}|{$text}", 'text' => $text], $texts, array_keys($texts)),
            $question->id,
        ), 'text');
    }

    /**
     * @param  array<string, string>  $columns
     * @return list<array{label: string|null, value: string}>
     */
    private function answers(SurveyQuestion $question, array $columns): array
    {
        if ($question->type->hasRows()) {
            return array_values(array_filter(array_map(fn (array $row): array => [
                'label' => self::text($row['label']),
                'value' => $this->label($question, $columns["{$question->title}_{$row['code']}"] ?? ''),
            ], $question->normalizedRows()), fn (array $answer): bool => $answer['value'] !== ''));
        }

        $codes = $question->type === SurveyQuestionType::MultipleChoice
            ? array_values(array_filter($question->answerCodes(), fn (string $code): bool => $this->ticked($question, $code, $columns)))
            : array_filter([$columns[$question->title] ?? ''], fn (string $answer): bool => $answer !== '');

        return array_values(array_map(function (string $code) use ($question, $columns): array {
            $isOther = in_array($code, [SurveyQuestionType::OTHER_ANSWER, SurveyQuestionType::OTHER_BOX], true) && $question->has_other;
            $value = match (true) {
                $isOther => $columns["{$question->title}_other"] ?? '',
                $question->type === SurveyQuestionType::Date => substr($code, 0, 10),
                $question->type === SurveyQuestionType::Number => $this->label($question, (string) ($this->numbers([$code])[0] ?? $code)),
                default => $this->label($question, $code),
            };

            return ['label' => $isOther ? $this->label($question, $code) : null, 'value' => $value];
        }, $codes));
    }

    private function label(SurveyQuestion $question, string $code): string
    {
        if ($question->type === SurveyQuestionType::Number) {
            return app()->getLocale() === 'lt' ? str_replace('.', ',', $code) : $code;
        }

        if ($question->type === SurveyQuestionType::YesNo) {
            return match ($code) {
                'Y' => __('surveys.results.yes'),
                'N' => __('surveys.results.no'),
                default => $code,
            };
        }

        if ($question->has_other && in_array($code, [SurveyQuestionType::OTHER_ANSWER, SurveyQuestionType::OTHER_BOX], true)) {
            return __('surveys.results.other');
        }

        $option = array_find($question->normalizedOptions(), fn (array $option): bool => $option['code'] === $code);

        return $option === null ? $code : (self::text($option['label']) ?: $code);
    }

    /**
     * @param  list<string>  $answers
     * @return list<float>
     */
    private function numbers(array $answers): array
    {
        return array_values(array_filter(array_map(floatval(...), array_filter($answers, is_numeric(...))), is_finite(...)));
    }

    /** @param list<float> $numbers */
    private function median(array $numbers): ?float
    {
        if ($numbers === []) {
            return null;
        }

        sort($numbers);
        $middle = intdiv(count($numbers), 2);

        return count($numbers) % 2 === 1 ? $numbers[$middle] : ($numbers[$middle - 1] + $numbers[$middle]) / 2;
    }

    /**
     * @template T of array{id: string}
     *
     * @param  list<T>  $items
     * @return list<T>
     */
    private function shuffled(array $items, string $purpose): array
    {
        $rank = fn (array $item): string => hash_hmac('sha256', "{$purpose}|{$item['id']}", $this->secret);
        usort($items, fn (array $first, array $second): int => $rank($first) <=> $rank($second));

        return $items;
    }

    /** @param array<string, string|null> $translations */
    private static function text(array $translations): string
    {
        return (string) (($translations[app()->getLocale()] ?? null) ?: ($translations['lt'] ?? ''));
    }
}
