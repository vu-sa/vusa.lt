<?php

namespace App\Support\Surveys;

use App\Enums\SurveyQuestionType;

/**
 * Field-level diffing and translated text formatting for SurveyComparison.
 *
 * @phpstan-import-type Text from SurveyComparison
 * @phpstan-import-type Change from SurveyComparison
 */
final readonly class SurveyComparisonDiff
{
    /**
     * @param  array<string, array<string, mixed>>  $questions
     * @param  array<string, array<string, mixed>>  $sections
     * @param  array<string, array{node: array<string, mixed>, section: string}>  $templateQuestions
     * @param  array<string, array<string, mixed>>  $templateSections
     */
    public function __construct(
        private array $questions,
        private array $sections,
        private array $templateQuestions,
        private array $templateSections,
    ) {}

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     * @return list<Change>
     */
    public function settings(?array $old, ?array $new): array
    {
        return $old === null || $new === null ? [] : $this->present([
            $this->text('description', $old['description'], $new['description']),
            $this->text('welcome_text', $old['welcome_text'], $new['welcome_text']),
            $this->flag('is_anonymous', $old['is_anonymous'], $new['is_anonymous']),
        ]);
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return list<Change>
     */
    public function sectionChanges(array $old, array $new, string $versionId): array
    {
        return $this->present([
            $this->text('title', $old['title'], $new['title']),
            $this->text('intro', $old['intro'], $new['intro']),
            $this->path($old) === $this->path($new, $versionId) ? null : $this->change('path', $this->pathText($old, $versionId), $this->pathText($new)),
        ]);
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return list<Change>
     */
    public function questionChanges(array $old, array $new, string $versionId): array
    {
        $type = fn (array $question): array => $this->translated(fn (string $locale): string => SurveyQuestionType::from($question['type'])->label($locale));

        return $this->present([
            $this->text('question', $old['question'], $new['question']),
            $this->text('help', $old['help'], $new['help']),
            $old['type'] === $new['type'] ? null : $this->change('type', $type($old), $type($new)),
            ...$this->labels('row', $old['rows'] ?? [], $new['rows'] ?? []),
            ...$this->labels('option', $old['options'] ?? [], $new['options'] ?? []),
            $this->flag('has_other', $old['has_other'], $new['has_other']),
            $this->flag('is_required', $old['is_required'], $new['is_required']),
            $this->number('number_min', $old['number_min'], $new['number_min']),
            $this->number('number_max', $old['number_max'], $new['number_max']),
            $this->flag('is_integer', $old['is_integer'], $new['is_integer']),
            $this->condition($old) === $this->condition($new, $versionId) ? null : $this->change('visible_if', $this->conditionText($old, $versionId), $this->conditionText($new)),
        ]);
    }

    /**
     * Answers are matched by code, then by text, since a retyped code changes nothing for a respondent.
     *
     * @param  list<array{code: string, label: Text}>  $old
     * @param  list<array{code: string, label: Text}>  $new
     * @return list<Change>
     */
    private function labels(string $part, array $old, array $new): array
    {
        $pairs = $this->pairLabels($old, $new);
        $changes = [];

        foreach ($old as $from => $item) {
            $changes[] = isset($pairs[$from])
                ? $this->text($part, $item['label'], $new[$pairs[$from]]['label'])
                : ['part' => $part, 'status' => 'removed', 'old' => $item['label'], 'new' => null];
        }

        foreach ($new as $to => $item) {
            if (! in_array($to, $pairs, true)) {
                $changes[] = ['part' => $part, 'status' => 'added', 'old' => null, 'new' => $item['label']];
            }
        }

        ksort($pairs);
        $order = array_values($pairs);
        $sorted = $order;
        sort($sorted);
        if ($order !== $sorted) {
            $list = fn (array $items): array => $this->translated(fn (string $locale): string => implode(', ', array_map(fn (array $item): string => $this->local($item['label'], $locale), $items)));
            $changes[] = $this->change("{$part}_order", $list($old), $list($new));
        }

        return $this->present($changes);
    }

    /**
     * @param  list<array{code: string, label: Text}>  $old
     * @param  list<array{code: string, label: Text}>  $new
     * @return array<int, int>
     */
    private function pairLabels(array $old, array $new): array
    {
        $pairs = [];
        $matchers = [
            fn (array $a, array $b): bool => $a['code'] === $b['code'],
            fn (array $a, array $b): bool => $a['label']['lt'] !== '' && $a['label']['lt'] === $b['label']['lt'],
        ];

        foreach ($matchers as $same) {
            foreach ($old as $from => $before) {
                foreach ($new as $to => $after) {
                    if (! isset($pairs[$from]) && ! in_array($to, $pairs, true) && $same($before, $after)) {
                        $pairs[$from] = $to;
                    }
                }
            }
        }

        return $pairs;
    }

    /**
     * Rules with survey rows replaced by the template rows they came from, so ids do not count as changes.
     *
     * @param  array<string, mixed>  $question
     * @return array<string, mixed>|null
     */
    private function condition(array $question, ?string $versionId = null): ?array
    {
        $visibility = $question['visible_if'];
        if ($visibility === null) {
            return null;
        }

        $rules = array_map(fn (array $rule): array => [...$rule, 'question' => $this->templateKey($this->questions, $rule['question'], $versionId)], $visibility['rules']);
        usort($rules, fn (array $a, array $b): int => json_encode($a) <=> json_encode($b));

        return ['match' => count($rules) > 1 ? $visibility['match'] : 'all', 'rules' => $rules];
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function path(array $section, ?string $versionId = null): array
    {
        $destination = fn (array $to): array => ['type' => $to['type'], 'key' => isset($to['key']) ? $this->templateKey($this->sections, $to['key'], $versionId) : null];
        $branches = array_map(fn (array $branch): array => ['code' => $branch['code'], 'to' => $destination($branch['to'])], $section['branches']);
        usort($branches, fn (array $a, array $b): int => $a['code'] <=> $b['code']);

        return [
            'next' => $destination($section['next']),
            'decides_by' => $section['branches'] === [] ? null : $this->templateKey($this->questions, $section['decides_by'], $versionId),
            'branches' => $branches,
        ];
    }

    /** @param array<string, array<string, mixed>> $nodes */
    private function templateKey(array $nodes, string $key, ?string $versionId): string
    {
        $link = $versionId === null ? null : ($nodes[$key]['link'] ?? null);

        return $link !== null && $link['version_id'] === $versionId ? $link['key'] : $key;
    }

    /**
     * @param  array<string, mixed>  $question
     * @return Text
     */
    private function conditionText(array $question, ?string $versionId = null): array
    {
        $visibility = $question['visible_if'];

        return $this->translated(fn (string $locale): string => $visibility === null
            ? trans('surveys.comparison.always_shown', [], $locale)
            : implode(trans($visibility['match'] === 'all' ? 'surveys.flow.join_all' : 'surveys.flow.join_any', [], $locale), array_map(
                fn (array $rule): string => $this->ruleText($rule, $this->findQuestion($rule['question'], $versionId), $locale),
                $visibility['rules'],
            )));
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>|null  $source
     */
    private function ruleText(array $rule, ?array $source, string $locale): string
    {
        if ($source === null) {
            return '?';
        }

        $row = array_find($source['rows'] ?? [], fn (array $row): bool => $row['code'] === $rule['row']);
        $values = array_map(fn (mixed $value): string => $this->answerText($source, (string) $value, $locale), $rule['value'] === null ? [] : (array) $rule['value']);

        return implode(' ', array_filter([
            '„'.$this->local($source['question'], $locale).'“',
            $row === null ? '' : '('.$this->local($row['label'], $locale).')',
            trans("surveys.flow.operators.{$rule['operator']}", [], $locale),
            implode(', ', $values),
        ], fn (string $part): bool => $part !== ''));
    }

    /** @param array<string, mixed> $question */
    private function answerText(array $question, string $code, string $locale): string
    {
        if ($question['type'] === SurveyQuestionType::YesNo->value) {
            return trans($code === 'Y' ? 'common.yes' : 'common.no', [], $locale);
        }

        if (in_array($code, [SurveyQuestionType::OTHER_ANSWER, SurveyQuestionType::OTHER_BOX], true)) {
            return trans('analytics.kinds.other', [], $locale);
        }

        $option = array_find($question['options'] ?? [], fn (array $option): bool => $option['code'] === $code);

        return $option === null ? $code : $this->local($option['label'], $locale);
    }

    /**
     * @param  array<string, mixed>  $section
     * @return Text
     */
    private function pathText(array $section, ?string $versionId = null): array
    {
        $decider = $section['branches'] === [] ? null : $this->findQuestion($section['decides_by'], $versionId);

        return $this->translated(fn (string $locale): string => implode('; ', [
            trans('surveys.flow.next_line', ['destination' => $this->destinationText($section['next'], $versionId, $locale)], $locale),
            ...array_map(fn (array $branch): string => trans('surveys.flow.branch_line', [
                'answer' => $decider === null ? $branch['code'] : $this->answerText($decider, $branch['code'], $locale),
                'destination' => $this->destinationText($branch['to'], $versionId, $locale),
            ], $locale), $section['branches']),
        ]));
    }

    /** @param array<string, mixed> $destination */
    private function destinationText(array $destination, ?string $versionId, string $locale): string
    {
        $section = isset($destination['key'])
            ? ($versionId === null ? ($this->sections[$destination['key']] ?? null) : ($this->templateSections["{$versionId}|{$destination['key']}"] ?? null))
            : null;

        return match (true) {
            $destination['type'] === 'end' => trans('surveys.flow.survey_end', [], $locale),
            $section !== null => $this->local($section['title'], $locale),
            default => trans('surveys.flow.next_section', [], $locale),
        };
    }

    /** @return array<string, mixed>|null */
    private function findQuestion(?string $key, ?string $versionId): ?array
    {
        return $versionId === null ? ($this->questions[$key] ?? null) : ($this->templateQuestions["{$versionId}|{$key}"]['node'] ?? null);
    }

    /**
     * @param  Text  $old
     * @param  Text  $new
     * @return Change|null
     */
    private function text(string $part, array $old, array $new): ?array
    {
        return $old === $new ? null : $this->change($part, $old, $new);
    }

    /** @return Change|null */
    private function flag(string $part, bool $old, bool $new): ?array
    {
        $text = fn (bool $value): array => $this->translated(fn (string $locale): string => trans($value ? 'common.yes' : 'common.no', [], $locale));

        return $old === $new ? null : $this->change($part, $text($old), $text($new));
    }

    /** @return Change|null */
    private function number(string $part, ?float $old, ?float $new): ?array
    {
        $text = fn (?float $value): array => ['lt' => str_replace('.', ',', (string) $value), 'en' => (string) $value];

        return $old === $new ? null : $this->change($part, $text($old), $text($new));
    }

    /**
     * @param  Text  $old
     * @param  Text  $new
     * @return Change
     */
    private function change(string $part, array $old, array $new): array
    {
        return ['part' => $part, 'status' => 'changed', 'old' => $old, 'new' => $new];
    }

    /**
     * @param  list<Change|null>  $changes
     * @return list<Change>
     */
    private function present(array $changes): array
    {
        return array_values(array_filter($changes));
    }

    /**
     * @param  callable(string): string  $text
     * @return Text
     */
    private function translated(callable $text): array
    {
        return ['lt' => $text('lt'), 'en' => $text('en')];
    }

    /** @param Text $text */
    private function local(array $text, string $locale): string
    {
        return $text[$locale] !== '' ? $text[$locale] : $text['lt'];
    }
}
