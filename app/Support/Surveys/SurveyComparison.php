<?php

namespace App\Support\Surveys;

use App\Enums\SurveyQuestionType;

/**
 * What a survey's author changed after copying templates. Every row is compared with the version it came from,
 * so a template edited later never shows up as the author's change. Pure: the trees are already loaded.
 *
 * @phpstan-type Text array{lt: string, en: string}
 * @phpstan-type Change array{part: string, status: 'changed'|'added'|'removed', old: Text|null, new: Text|null}
 * @phpstan-type Source array{name: Text, number: int}
 * @phpstan-type QuestionRow array{id: string|null, code: string, type: string, text: Text, status: 'same'|'changed'|'added'|'removed'|'own', is_moved: bool, source: Source|null, changes: list<Change>}
 * @phpstan-type SectionRow array{id: string|null, title: Text, status: 'same'|'changed'|'added'|'removed'|'own', is_moved: bool, source: Source|null, changes: list<Change>, questions: list<QuestionRow>}
 * @phpstan-type Counts array{changed: int, added: int, removed: int, moved: int}
 */
final class SurveyComparison
{
    /** @var array<string, array<string, mixed>> Survey questions by id. */
    private array $questions = [];

    /** @var array<string, array<string, mixed>> Survey sections by id. */
    private array $sections = [];

    /** @var array<string, array{node: array<string, mixed>, section: string}> Template questions by "version|key". */
    private array $templateQuestions = [];

    /** @var array<string, array<string, mixed>> Template sections by "version|key". */
    private array $templateSections = [];

    /** @param array<string, array{tree: SurveyTree, name: Text, number: int}> $versions Every version the survey links to, by id. */
    public function __construct(private readonly SurveyTree $survey, private readonly array $versions, private readonly ?string $surveyVersionId)
    {
        foreach ($survey->sections as $section) {
            $this->sections[$section['key']] = $section;
            foreach ($section['questions'] as $question) {
                $this->questions[$question['key']] = $question;
            }
        }

        foreach ($versions as $id => $version) {
            foreach ($version['tree']->sections as $section) {
                $this->templateSections["{$id}|{$section['key']}"] = $section;
                foreach ($section['questions'] as $question) {
                    $this->templateQuestions["{$id}|{$question['key']}"] = ['node' => $question, 'section' => $section['key']];
                }
            }
        }
    }

    /**
     * Null when nothing in the survey came from a template.
     *
     * @return array{source: Source|null, counts: array{questions: Counts, sections: Counts, settings: int}, is_anonymity_removed: bool, settings: list<Change>, sections: list<SectionRow>}|null
     */
    public function result(): ?array
    {
        if ($this->versions === []) {
            return null;
        }

        $sections = $this->compareSections();
        $settings = $this->settings();

        return [
            'source' => $this->surveyVersionId === null ? null : $this->source($this->surveyVersionId),
            'counts' => [
                'questions' => $this->counts(array_merge(...array_column($sections, 'questions'))),
                'sections' => $this->counts($sections),
                'settings' => count($settings),
            ],
            'is_anonymity_removed' => ($this->templateSettings()['is_anonymous'] ?? false) && ! ($this->survey->settings['is_anonymous'] ?? true),
            'settings' => $settings,
            'sections' => $sections,
        ];
    }

    /** @return list<SectionRow> */
    private function compareSections(): array
    {
        $matched = [];
        $keys = [];
        foreach ($this->survey->sections as $section) {
            $key = $this->baselineKey($section);
            $keys[$section['key']] = $key !== null && ! in_array($key, $matched, true) ? $matched[] = $key : null;
        }

        $moved = $this->moved(array_values(array_filter($keys)), $this->baselineOrder());
        $rows = [];
        foreach ($this->survey->sections as $section) {
            $rows[] = ['key' => $keys[$section['key']], 'row' => $this->section($section, $keys[$section['key']], $moved)];
        }

        foreach ($this->baselineOrder() as $position => $key) {
            if (! in_array($key, $matched, true)) {
                $rows = $this->insertAfter($rows, array_slice($this->baselineOrder(), 0, $position), $key, $this->removedSection($key));
            }
        }

        return array_column($rows, 'row');
    }

    /** @return SectionRow */
    private function section(array $section, ?string $baselineKey, array $moved): array
    {
        $link = $section['link'];
        $baseline = $link === null ? null : ($this->templateSections["{$link['version_id']}|{$link['key']}"] ?? null);
        $changes = $baseline === null ? [] : $this->sectionChanges($baseline, $section, $link['version_id']);

        return [
            'id' => $section['key'],
            'title' => $section['title'],
            'status' => match (true) {
                $this->surveyVersionId !== null && $baselineKey === null => 'added',
                $baseline === null => 'own',
                default => $changes === [] ? 'same' : 'changed',
            },
            'is_moved' => $baselineKey !== null && in_array($baselineKey, $moved, true),
            'source' => $baseline === null ? null : $this->source($link['version_id']),
            'changes' => $changes,
            'questions' => $this->compareQuestions($section, $baseline, $link),
        ];
    }

    /**
     * @param  array{version_id: string, key: string}|null  $sectionLink
     * @return list<QuestionRow>
     */
    private function compareQuestions(array $section, ?array $baseline, ?array $sectionLink): array
    {
        $expected = $baseline === null ? [] : array_column($baseline['questions'], 'key');
        $present = [];
        $here = [];
        foreach ($section['questions'] as $question) {
            $link = $question['link'];
            $isHere = $link !== null && $link['version_id'] === ($sectionLink['version_id'] ?? null)
                && in_array($link['key'], $expected, true) && ! in_array($link['key'], $present, true);
            if ($isHere) {
                $present[] = $link['key'];
            }
            $here[$question['key']] = $isHere ? $link['key'] : null;
        }

        $reordered = $this->moved($present, $expected);
        $rows = [];
        foreach ($section['questions'] as $question) {
            $key = $here[$question['key']];
            $rows[] = ['key' => $key, 'row' => $this->question($question, $key !== null, $key !== null && in_array($key, $reordered, true), $baseline !== null)];
        }

        foreach ($expected as $position => $key) {
            if (! in_array($key, $present, true) && ! $this->livesElsewhere($sectionLink['version_id'], $sectionLink['key'], $key)) {
                $removed = $this->removedQuestion($sectionLink['version_id'], $key);
                $rows = $this->insertAfter($rows, array_slice($expected, 0, $position), $key, $removed);
            }
        }

        return array_column($rows, 'row');
    }

    /** @return QuestionRow */
    private function question(array $question, bool $isInPlace, bool $isReordered, bool $hasSectionBaseline): array
    {
        $link = $question['link'];
        $baseline = $link === null ? null : ($this->templateQuestions["{$link['version_id']}|{$link['key']}"] ?? null);
        $changes = $baseline === null ? [] : $this->questionChanges($baseline['node'], $question, $link['version_id']);
        $hasContext = $hasSectionBaseline || $this->surveyVersionId !== null;
        $isMoved = ! $isInPlace && $baseline !== null && $this->isOnlyCopy($question) && $this->cameFromLinkedSection($link, $baseline['section']);

        return [
            'id' => $question['key'],
            'code' => $question['title'],
            'type' => $question['type'],
            'text' => $question['question'],
            'status' => match (true) {
                $isInPlace || $isMoved => $changes === [] ? 'same' : 'changed',
                $hasContext => 'added',
                $baseline === null => 'own',
                default => $changes === [] ? 'same' : 'changed',
            },
            'is_moved' => $isMoved || $isReordered,
            'source' => $baseline === null ? null : $this->source($link['version_id']),
            'changes' => $changes,
        ];
    }

    /** A question that left its section still belongs to the survey's own template or to a section that is here too. */
    private function cameFromLinkedSection(array $link, string $sectionKey): bool
    {
        return $link['version_id'] === $this->surveyVersionId
            || array_any($this->sections, fn (array $section): bool => $section['link'] === ['version_id' => $link['version_id'], 'key' => $sectionKey]);
    }

    private function isOnlyCopy(array $question): bool
    {
        $first = array_find($this->questions, fn (array $other): bool => $other['link'] === $question['link']);

        return $first['key'] === $question['key'];
    }

    private function livesElsewhere(string $versionId, string $sectionKey, string $key): bool
    {
        return array_any($this->sections, fn (array $section): bool => $section['link'] !== ['version_id' => $versionId, 'key' => $sectionKey]
            && array_any($section['questions'], fn (array $question): bool => $question['link'] === ['version_id' => $versionId, 'key' => $key]));
    }

    /** @return SectionRow */
    private function removedSection(string $key): array
    {
        $section = $this->templateSections["{$this->surveyVersionId}|{$key}"];
        $questions = [];
        foreach ($section['questions'] as $question) {
            if (! $this->livesElsewhere($this->surveyVersionId, $key, $question['key'])) {
                $questions[] = $this->removedQuestion($this->surveyVersionId, $question['key']);
            }
        }

        return [
            'id' => null, 'title' => $section['title'], 'status' => 'removed', 'is_moved' => false,
            'source' => $this->source($this->surveyVersionId), 'changes' => [], 'questions' => $questions,
        ];
    }

    /** @return QuestionRow */
    private function removedQuestion(string $versionId, string $key): array
    {
        $question = $this->templateQuestions["{$versionId}|{$key}"]['node'];

        return [
            'id' => null, 'code' => $question['title'], 'type' => $question['type'], 'text' => $question['question'],
            'status' => 'removed', 'is_moved' => false, 'source' => $this->source($versionId), 'changes' => [],
        ];
    }

    /** @return list<Change> */
    private function settings(): array
    {
        $old = $this->templateSettings();
        $new = $this->survey->settings;

        return $old === null || $new === null ? [] : $this->present([
            $this->text('description', $old['description'], $new['description']),
            $this->text('welcome_text', $old['welcome_text'], $new['welcome_text']),
            $this->flag('is_anonymous', $old['is_anonymous'], $new['is_anonymous']),
        ]);
    }

    /** @return list<Change> */
    private function sectionChanges(array $old, array $new, string $versionId): array
    {
        return $this->present([
            $this->text('title', $old['title'], $new['title']),
            $this->text('intro', $old['intro'], $new['intro']),
            $this->path($old) === $this->path($new, $versionId) ? null : $this->change('path', $this->pathText($old, $versionId), $this->pathText($new)),
        ]);
    }

    /** @return list<Change> */
    private function questionChanges(array $old, array $new, string $versionId): array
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
        $pairs = [];
        foreach ([fn (array $a, array $b): bool => $a['code'] === $b['code'], fn (array $a, array $b): bool => $a['label']['lt'] !== '' && $a['label']['lt'] === $b['label']['lt']] as $same) {
            foreach ($old as $from => $before) {
                foreach ($new as $to => $after) {
                    if (! isset($pairs[$from]) && ! in_array($to, $pairs, true) && $same($before, $after)) {
                        $pairs[$from] = $to;
                    }
                }
            }
        }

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

        return $changes;
    }

    /** Rules with survey rows replaced by the template rows they came from, so ids do not count as changes. */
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

    /** @return Text */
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

    private function answerText(array $question, string $code, string $locale): string
    {
        if ($question['type'] === SurveyQuestionType::YesNo->value) {
            return trans($code === 'Y' ? 'surveys.results.yes' : 'surveys.results.no', [], $locale);
        }

        if (in_array($code, [SurveyQuestionType::OTHER_ANSWER, SurveyQuestionType::OTHER_BOX], true)) {
            return trans('surveys.results.other', [], $locale);
        }

        $option = array_find($question['options'] ?? [], fn (array $option): bool => $option['code'] === $code);

        return $option === null ? $code : $this->local($option['label'], $locale);
    }

    /** @return Text */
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
        $text = fn (bool $value): array => $this->translated(fn (string $locale): string => trans($value ? 'surveys.results.yes' : 'surveys.results.no', [], $locale));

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

    /** @return Counts */
    private function counts(array $rows): array
    {
        $count = fn (string $status): int => count(array_filter($rows, fn (array $row): bool => $row['status'] === $status));

        return [
            'changed' => $count('changed'),
            'added' => $count('added'),
            'removed' => $count('removed'),
            'moved' => count(array_filter($rows, fn (array $row): bool => $row['is_moved'])),
        ];
    }

    private function templateSettings(): ?array
    {
        return $this->surveyVersionId === null ? null : $this->versions[$this->surveyVersionId]['tree']->settings;
    }

    private function baselineKey(array $section): ?string
    {
        $link = $section['link'];

        return $this->surveyVersionId !== null && $link !== null && $link['version_id'] === $this->surveyVersionId ? $link['key'] : null;
    }

    /** @return list<string> */
    private function baselineOrder(): array
    {
        return $this->surveyVersionId === null ? [] : array_column($this->versions[$this->surveyVersionId]['tree']->sections, 'key');
    }

    /**
     * The fewest rows that had to move: everything outside the longest run still in template order.
     *
     * @param  list<string>  $current
     * @param  list<string>  $expected
     * @return list<string>
     */
    private function moved(array $current, array $expected): array
    {
        $positions = array_flip($expected);
        $runs = [];
        foreach ($current as $key) {
            $best = [];
            foreach ($runs as $run) {
                if ($positions[end($run)] < $positions[$key] && count($run) > count($best)) {
                    $best = $run;
                }
            }
            $runs[] = [...$best, $key];
        }

        usort($runs, fn (array $a, array $b): int => count($b) <=> count($a));

        return array_values(array_diff($current, $runs[0] ?? []));
    }

    /**
     * @param  list<array{key: string|null, row: array<string, mixed>}>  $rows
     * @param  list<string>  $earlier
     * @return list<array{key: string|null, row: array<string, mixed>}>
     */
    private function insertAfter(array $rows, array $earlier, string $key, array $row): array
    {
        $position = 0;
        foreach ($rows as $index => $existing) {
            if ($existing['key'] !== null && in_array($existing['key'], $earlier, true)) {
                $position = $index + 1;
            }
        }

        array_splice($rows, $position, 0, [['key' => $key, 'row' => $row]]);

        return $rows;
    }

    /** @return Source */
    private function source(string $versionId): array
    {
        return ['name' => $this->versions[$versionId]['name'], 'number' => $this->versions[$versionId]['number']];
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
