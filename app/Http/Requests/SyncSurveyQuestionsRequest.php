<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesSurveyQuestions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SyncSurveyQuestionsRequest extends FormRequest
{
    use ValidatesSurveyQuestions;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'questions' => ['present', 'array', 'list', 'max:200'],
            'questions.*' => ['required', 'array:title,type,group_name,question,help,is_required,options,survey_question_template_id'],
            'questions.*.survey_question_template_id' => ['nullable', 'ulid'],
            ...$this->questionRules('questions.*.'),
        ];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $questions = $validator->validated()['questions'];
            $codes = array_map(strtolower(...), array_column($questions, 'title'));

            if (count($codes) !== count(array_unique($codes))) {
                $validator->errors()->add('questions', __('surveys.validation.duplicate_titles'));
            }

            foreach ($questions as $index => $question) {
                $this->validateAnswerCodes($validator, $question, "questions.{$index}.");
            }
        }];
    }
}
