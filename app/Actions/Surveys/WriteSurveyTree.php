<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;

final class WriteSurveyTree
{
    /**
     * @param  Collection<string, SurveySection>  $existingSections
     * @param  Collection<string, SurveyQuestion>  $existingQuestions
     */
    public function execute(Survey $survey, array $sections, Collection $existingSections, Collection $existingQuestions): void
    {
        $questions = array_merge(...array_column($sections, 'questions'));
        $survey->questions()->reorder()->whereKeyNot(array_values(array_filter(array_column($questions, 'id'))))->delete();

        foreach ($questions as $index => $question) {
            $existing = $existingQuestions->get($question['id'] ?? '');
            if ($existing !== null && $existing->title !== $question['title']) {
                $existing->update(['title' => "~{$index}"]);
            }
        }

        $savedSections = [];
        $savedQuestions = [];
        foreach ($sections as $order => $section) {
            $model = $existingSections->get($section['id'] ?? '') ?? $survey->sections()->make();
            $this->setLink($model, $section['template'] ?? null);
            $model->fill([
                'title' => $section['title'] + ['en' => null],
                'intro' => ($section['intro'] ?? []) + ['lt' => null, 'en' => null],
                'order' => $order,
            ])->save();
            $savedSections[$section['key']] = $model;

            foreach ($section['questions'] as $position => $question) {
                $type = SurveyQuestionType::from($question['type']);
                $item = $existingQuestions->get($question['id'] ?? '') ?? $survey->questions()->make();
                $this->setLink($item, $question['template'] ?? null);
                $item->fill([
                    'title' => $question['title'],
                    'question' => $question['question'] + ['en' => null],
                    'help' => ($question['help'] ?? []) + ['lt' => null, 'en' => null],
                    'survey_section_id' => $model->id,
                    'type' => $type,
                    ...$type->fields($question),
                    'is_required' => $question['is_required'] ?? false,
                    'order' => $position,
                ])->save();
                $savedQuestions[$question['key']] = $item;
            }
        }

        $this->saveReferences($sections, $savedSections, $savedQuestions);
        $retainedSectionIds = array_map(fn (SurveySection $section): string => $section->id, $savedSections);
        $survey->sections()->reorder()->whereKeyNot(array_values($retainedSectionIds))->delete();
    }

    private function setLink(SurveySection|SurveyQuestion $node, ?array $link): void
    {
        if (! $node->exists && $link !== null) {
            $node->survey_template_version_id = $link['version_id'];
            $node->template_key = $link['key'];
        }
    }

    private function saveReferences(array $sections, array $savedSections, array $savedQuestions): void
    {
        foreach ($sections as $section) {
            $next = $this->destination($section['next'], $savedSections);
            $savedSections[$section['key']]->update([
                'next_section_id' => $next['section_id'],
                'ends_survey' => $next['ends'],
                'decides_by_question_id' => ($savedQuestions[$section['decides_by'] ?? ''] ?? null)?->id,
                'branches' => array_map(fn (array $branch): array => [
                    'code' => $branch['code'],
                    ...$this->destination($branch['to'], $savedSections),
                ], $section['branches']),
            ]);

            foreach ($section['questions'] as $question) {
                $visibility = $question['visible_if'] ?? null;
                if ($visibility !== null) {
                    $visibility['rules'] = array_map(fn (array $rule): array => [
                        'question_id' => $savedQuestions[$rule['question']]->id,
                        ...Arr::only($rule, ['operator', 'value']),
                        ...(isset($rule['row']) ? ['row' => $rule['row']] : []),
                    ], $visibility['rules']);
                }

                $savedQuestions[$question['key']]->update(['visible_if' => $visibility]);
            }
        }
    }

    /** @return array{section_id: string|null, ends: bool} */
    private function destination(array $destination, array $sections): array
    {
        return [
            'section_id' => $destination['type'] === 'section' ? $sections[$destination['key']]->id : null,
            'ends' => $destination['type'] === 'end',
        ];
    }
}
