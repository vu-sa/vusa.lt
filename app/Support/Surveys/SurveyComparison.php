<?php

namespace App\Support\Surveys;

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

    private readonly SurveyComparisonDiff $diff;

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

        $this->diff = new SurveyComparisonDiff($this->questions, $this->sections, $this->templateQuestions, $this->templateSections);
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
        $settings = $this->diff->settings($this->templateSettings(), $this->survey->settings);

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
        $changes = $baseline === null ? [] : $this->diff->sectionChanges($baseline, $section, $link['version_id']);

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
        $changes = $baseline === null ? [] : $this->diff->questionChanges($baseline['node'], $question, $link['version_id']);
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
}
