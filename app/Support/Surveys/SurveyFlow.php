<?php

namespace App\Support\Surveys;

use App\Models\SurveyQuestion;
use App\Models\SurveySection;

/**
 * @phpstan-type Edge array{from: string, to: string|null, question_id: string|null, codes: list<string>, default: bool}
 * @phpstan-type Condition array{rejoin: string|null, incoming: list<Edge>}
 */
final class SurveyFlow
{
    /** @var array<string, SurveySection> */
    public readonly array $sections;

    /** @var array<string, SurveyQuestion> */
    public readonly array $questions;

    /** @var array<string, list<Edge>> */
    public readonly array $edges;

    /** @var array<string, Condition> */
    public readonly array $conditions;

    /** @param iterable<SurveySection> $sections Ordered sections with their ordered questions already loaded. */
    public function __construct(iterable $sections)
    {
        $ordered = [];
        $questions = [];
        foreach ($sections as $section) {
            $ordered[$section->id] = $section;
            foreach ($section->getRelation('questions') as $question) {
                $questions[$question->id] = $question;
            }
        }

        $this->sections = $ordered;
        $this->questions = $questions;
        $this->edges = $this->buildEdges();
        $this->conditions = $this->buildConditions();
    }

    /** @return list<string> */
    public function reachableSections(): array
    {
        return array_keys($this->conditions);
    }

    /** @return array<string, list<Edge>> */
    private function buildEdges(): array
    {
        $ids = array_keys($this->sections);
        $edges = [];

        foreach ($ids as $position => $id) {
            $section = $this->sections[$id];
            $next = $ids[$position + 1] ?? null;
            $mapped = [];
            $edges[$id] = [];
            $decider = $section->decides_by_question_id;

            foreach ($section->branches ?? [] as $branch) {
                $target = $branch['ends'] ? null : ($branch['section_id'] ?? $next);
                $mapped[$target ?? ''][] = $branch['code'];
            }

            foreach ($mapped as $target => $codes) {
                $edges[$id][] = ['from' => $id, 'to' => $target === '' ? null : $target, 'question_id' => $decider, 'codes' => $codes, 'default' => false];
            }

            $codes = array_merge(...array_values($mapped));
            if ($codes === [] || count($codes) < count($this->questions[$decider]->normalizedOptions())) {
                $target = $section->ends_survey ? null : ($section->next_section_id ?? $next);
                $edges[$id][] = ['from' => $id, 'to' => $target, 'question_id' => $decider, 'codes' => $codes, 'default' => true];
            }
        }

        return $edges;
    }

    /** @return array<string, Condition> */
    private function buildConditions(): array
    {
        $entry = array_key_first($this->sections);
        $incoming = [];
        $dominators = [];

        foreach ($this->edges as $id => $edges) {
            $parents = $incoming[$id] ?? [];
            if ($id !== $entry && $parents === []) {
                continue;
            }

            $common = $this->intersection(array_map(fn (array $edge): array => $dominators[$edge['from']], $parents));
            $dominators[$id] = [$id => true] + $common;

            foreach ($edges as $edge) {
                if ($edge['to'] !== null) {
                    $incoming[$edge['to']][] = $edge;
                }
            }
        }

        $postDominators = ['' => ['' => true]];
        foreach (array_reverse(array_keys($dominators)) as $id) {
            $common = $this->intersection(array_map(fn (array $edge): array => $postDominators[$edge['to'] ?? ''], $this->edges[$id]));
            $postDominators[$id] = [$id => true] + $common;
        }

        $conditions = [];
        foreach ($dominators as $id => $ancestors) {
            unset($ancestors[$id]);
            $rejoin = null;
            foreach ($ancestors as $ancestor => $unused) {
                if (isset($postDominators[$ancestor][$id])) {
                    $rejoin = $ancestor;
                }
            }

            $conditions[$id] = ['rejoin' => $rejoin, 'incoming' => $incoming[$id] ?? []];
        }

        return $conditions;
    }

    /**
     * @param  list<array<string, true>>  $sets
     * @return array<string, true>
     */
    private function intersection(array $sets): array
    {
        return match (count($sets)) {
            0 => [],
            1 => $sets[0],
            default => array_intersect_key(...$sets),
        };
    }
}
