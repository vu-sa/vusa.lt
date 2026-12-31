<?php

namespace App\Support\Surveys;

use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;

final readonly class SurveyTree
{
    private function __construct(public ?array $settings, public array $sections) {}

    public static function fromArray(array $tree): self
    {
        $settings = $tree['settings'] ?? null;
        $types = [];
        foreach ($tree['sections'] as $section) {
            foreach ($section['questions'] as $question) {
                $types[$question['key']] = SurveyQuestionType::from($question['type']);
            }
        }

        return new self($settings === null ? null : [
            'description' => self::translations($settings['description'] ?? null),
            'welcome_text' => self::translations($settings['welcome_text'] ?? null),
            'is_anonymous' => (bool) ($settings['is_anonymous'] ?? true),
        ], array_map(fn (array $section): array => [
            'key' => $section['key'],
            'title' => self::translations($section['title'] ?? null),
            'intro' => self::translations($section['intro'] ?? null),
            'next' => self::destination($section['next']),
            'decides_by' => $section['decides_by'],
            'branches' => array_map(fn (array $branch): array => [
                'code' => $branch['code'],
                'to' => self::destination($branch['to']),
            ], $section['branches']),
            ...self::provenance($section),
            'questions' => array_map(fn (array $question): array => self::question($question, $types), $section['questions']),
        ], $tree['sections']));
    }

    public static function fromSurvey(Survey $survey): self
    {
        return self::fromArray([
            'settings' => [
                'description' => $survey->getTranslations('description'),
                'welcome_text' => $survey->getTranslations('welcome_text'),
                'is_anonymous' => $survey->is_anonymous,
            ],
            'sections' => $survey->getRelation('sections')->map(self::fromSection(...))->all(),
        ]);
    }

    public function toArray(): array
    {
        return ['settings' => $this->settings, 'sections' => $this->sections];
    }

    public function contains(string $key, bool $question): bool
    {
        return in_array($key, array_column($this->nodes($question), 'key'), true);
    }

    /** @return list<string> */
    public static function originVersionIds(array $tree): array
    {
        $versions = [];
        foreach ($tree['sections'] as $section) {
            foreach ([$section, ...$section['questions']] as $node) {
                $id = $node['origin']['version_id'] ?? null;
                if (is_string($id)) {
                    $versions[$id] = $id;
                }
            }
        }

        return array_values($versions);
    }

    public function questionCount(): int
    {
        return count($this->nodes(true));
    }

    private function nodes(bool $question): array
    {
        return $question ? array_merge(...array_column($this->sections, 'questions')) : $this->sections;
    }

    private static function fromSection(SurveySection $section): array
    {
        return [
            'key' => $section->id,
            'title' => $section->getTranslations('title'),
            'intro' => $section->getTranslations('intro'),
            'next' => self::fromDestination($section->next_section_id, $section->ends_survey),
            'decides_by' => $section->decides_by_question_id,
            'branches' => array_map(fn (array $branch): array => [
                'code' => $branch['code'],
                'to' => self::fromDestination($branch['section_id'], $branch['ends']),
            ], $section->branches),
            'link' => self::link($section),
            'questions' => $section->getRelation('questions')->map(self::fromQuestion(...))->all(),
        ];
    }

    private static function fromQuestion(SurveyQuestion $question): array
    {
        return [
            'key' => $question->id,
            'title' => $question->title,
            'type' => $question->type->value,
            'question' => $question->getTranslations('question'),
            'help' => $question->getTranslations('help'),
            'options' => $question->options,
            'rows' => $question->rows,
            'has_other' => $question->has_other,
            'number_min' => $question->number_min,
            'number_max' => $question->number_max,
            'is_integer' => $question->is_integer,
            'is_required' => $question->is_required,
            'visible_if' => self::fromVisibility($question->visible_if),
            'link' => self::link($question),
        ];
    }

    private static function question(array $question, array $types): array
    {
        $type = $types[$question['key']];
        $fields = $type->fields($question);
        $visibility = $question['visible_if'] ?? null;
        if ($visibility !== null) {
            $visibility = [
                'match' => $visibility['match'],
                'rules' => array_map(fn (array $rule): array => [
                    'question' => $rule['question'],
                    'row' => $rule['row'] ?? null,
                    'operator' => $rule['operator'],
                    'value' => $rule['value'] !== null && ($types[$rule['question']] ?? null) === SurveyQuestionType::Number
                        ? (float) $rule['value'] : $rule['value'],
                ], $visibility['rules']),
            ];
        }

        return [
            'key' => $question['key'],
            'title' => $question['title'],
            'type' => $type->value,
            'question' => self::translations($question['question']),
            'help' => self::translations($question['help'] ?? null),
            'options' => $type->hasOptions() ? self::labels($fields['options'] ?? []) : null,
            'rows' => $type->hasRows() ? self::labels($fields['rows'] ?? []) : null,
            'has_other' => $fields['has_other'],
            'number_min' => $fields['number_min'] === null ? null : (float) $fields['number_min'],
            'number_max' => $fields['number_max'] === null ? null : (float) $fields['number_max'],
            'is_integer' => $fields['is_integer'],
            'is_required' => (bool) ($question['is_required'] ?? false),
            'visible_if' => $visibility,
            ...self::provenance($question),
        ];
    }

    private static function fromVisibility(?array $visibility): ?array
    {
        return $visibility === null ? null : [
            'match' => $visibility['match'],
            'rules' => array_map(fn (array $rule): array => [
                'question' => $rule['question_id'],
                'row' => $rule['row'] ?? null,
                'operator' => $rule['operator'], 'value' => $rule['value'],
            ], $visibility['rules']),
        ];
    }

    private static function destination(array $destination): array
    {
        return $destination['type'] === 'section'
            ? ['type' => 'section', 'key' => $destination['key']]
            : ['type' => $destination['type']];
    }

    private static function fromDestination(?string $key, bool $ends): array
    {
        return match (true) {
            $ends => ['type' => 'end'],
            $key !== null => ['type' => 'section', 'key' => $key],
            default => ['type' => 'next'],
        };
    }

    private static function provenance(array $node): array
    {
        $field = array_key_exists('link', $node) ? 'link' : 'origin';
        $reference = $node[$field] ?? null;

        return [$field => $reference === null ? null : ['version_id' => $reference['version_id'], 'key' => $reference['key']]];
    }

    /** @return array{version_id: string, key: string}|null */
    public static function link(SurveySection|SurveyQuestion $node): ?array
    {
        return $node->survey_template_version_id === null ? null
            : ['version_id' => $node->survey_template_version_id, 'key' => $node->template_key];
    }

    /** @return array{lt: string, en: string} */
    public static function translations(?array $translations): array
    {
        return ['lt' => (string) ($translations['lt'] ?? ''), 'en' => (string) ($translations['en'] ?? '')];
    }

    private static function labels(array $items): array
    {
        return array_map(fn (array $item): array => [
            'code' => (string) $item['code'],
            'label' => self::translations($item['label']),
        ], $items);
    }
}
