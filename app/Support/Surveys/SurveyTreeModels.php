<?php

namespace App\Support\Surveys;

use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use Illuminate\Database\Eloquent\Collection;

final class SurveyTreeModels
{
    /** @return Collection<int, SurveySection> */
    public static function sections(SurveyTree $tree): Collection
    {
        $sections = new Collection;

        foreach ($tree->sections as $order => $section) {
            $model = new SurveySection([
                'title' => $section['title'],
                'intro' => $section['intro'],
                'order' => $order,
                'next_section_id' => $section['next']['key'] ?? null,
                'ends_survey' => $section['next']['type'] === 'end',
                'decides_by_question_id' => $section['decides_by'],
                'branches' => array_map(fn (array $branch): array => [
                    'code' => $branch['code'],
                    'section_id' => $branch['to']['key'] ?? null,
                    'ends' => $branch['to']['type'] === 'end',
                ], $section['branches']),
            ]);
            $model->id = $section['key'];
            $model->setRelation('questions', new Collection(array_map(self::flowQuestion(...), $section['questions'], array_keys($section['questions']))));
            $sections->push($model);
        }

        return $sections;
    }

    private static function flowQuestion(array $question, int $order): SurveyQuestion
    {
        $model = new SurveyQuestion([
            'title' => $question['title'],
            'type' => $question['type'],
            'question' => $question['question'],
            'help' => $question['help'],
            'options' => $question['options'],
            'rows' => $question['rows'],
            'has_other' => $question['has_other'],
            'number_min' => $question['number_min'],
            'number_max' => $question['number_max'],
            'is_integer' => $question['is_integer'],
            'is_required' => $question['is_required'],
            'order' => $order,
            'visible_if' => self::visibility($question['visible_if']),
        ]);
        $model->id = $question['key'];

        return $model;
    }

    private static function visibility(?array $visibility): ?array
    {
        return $visibility === null ? null : [
            'match' => $visibility['match'],
            'rules' => array_map(fn (array $rule): array => [
                'question_id' => $rule['question'],
                'row' => $rule['row'],
                'operator' => $rule['operator'],
                'value' => $rule['value'],
            ], $visibility['rules']),
        ];
    }
}
