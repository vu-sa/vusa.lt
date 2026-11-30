<?php

namespace App\Http\Requests;

use App\Enums\SurveyQuestionType;
use App\Http\Requests\Concerns\ValidatesSurveyQuestions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SyncSurveyQuestionsRequest extends FormRequest
{
    use ValidatesSurveyQuestions;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $section = 'sections.*.';
        $question = $section.'questions.*.';
        $branch = $section.'branches.*.';
        $rule = $question.'visible_if.rules.*.';
        $key = ['required', 'string'];

        return [
            'sections' => ['required', 'array', 'list', 'max:50'],
            'sections.*' => ['required', 'array:id,key,title,intro,next,decides_by,branches,questions'],
            $section.'id' => ['nullable', 'ulid', 'distinct:ignore_case'],
            $section.'key' => $key,
            $section.'title' => ['required', 'array:lt,en'],
            $section.'title.lt' => ['required', 'string', 'max:255'],
            $section.'title.en' => ['nullable', 'string', 'max:255'],
            $section.'intro' => ['nullable', 'array:lt,en'],
            $section.'intro.lt' => ['nullable', 'string'],
            $section.'intro.en' => ['nullable', 'string'],
            ...$this->destinationRules($section.'next'),
            $section.'decides_by' => ['present', 'nullable', 'string'],
            $section.'branches' => ['present', 'array', 'list', 'max:50'],
            $section.'branches.*' => ['required', 'array:code,to'],
            $branch.'code' => ['required', 'string', 'max:20'],
            ...$this->destinationRules($branch.'to'),
            $section.'questions' => ['present', 'array', 'list', 'max:200'],
            $section.'questions.*' => ['required', 'array:id,key,title,type,question,help,is_required,options,survey_question_template_id,visible_if'],
            $question.'id' => ['nullable', 'ulid', 'distinct:ignore_case'],
            $question.'key' => $key,
            $question.'survey_question_template_id' => ['nullable', 'ulid'],
            ...$this->questionRules($question),
            $question.'visible_if' => ['nullable', 'array:match,rules', 'required_array_keys:match,rules'],
            $question.'visible_if.match' => ['required_with:'.$question.'visible_if', 'in:all,any'],
            $question.'visible_if.rules' => ['required_with:'.$question.'visible_if', 'array', 'list', 'min:1', 'max:10'],
            $question.'visible_if.rules.*' => ['required', 'array:question,row,operator,value'],
            $rule.'question' => $key,
            $rule.'row' => ['nullable', 'string', 'max:20', 'regex:/\A[A-Za-z0-9]+\z/'],
            $rule.'operator' => ['required', 'string'],
            $rule.'value' => ['present'],
        ];
    }

    /** @return array<string, list<string>> */
    private function destinationRules(string $path): array
    {
        return [
            $path => ['required', 'array:type,key'],
            $path.'.type' => ['required', 'in:next,section,end'],
            $path.'.key' => ['required_if:'.$path.'.type,section', 'prohibited_unless:'.$path.'.type,section', 'nullable', 'string'],
        ];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [$this->validateTree(...)];
    }

    private function validateTree(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $sections = $validator->validated()['sections'];
        $sectionPositions = array_flip(array_column($sections, 'key'));
        $seenKeys = [];
        $seenCodes = [];
        $earlier = [];

        foreach ($sections as $position => $section) {
            $path = "sections.{$position}";
            $this->rememberKey($validator, $seenKeys, $section['key'], $path);
            $this->validateDestination($validator, $section['next'], $sectionPositions, $position, $path.'.next');
            $this->validateBranches($validator, $section, $sectionPositions, $position, $path);

            foreach ($section['questions'] as $index => $question) {
                $questionPath = "{$path}.questions.{$index}";
                $this->rememberKey($validator, $seenKeys, $question['key'], $questionPath);
                $this->validateQuestionCodes($validator, $question, $questionPath.'.');
                $code = strtolower($question['title']);

                if (isset($seenCodes[$code])) {
                    $this->error($validator, $questionPath.'.title', 'duplicate_titles');
                }

                $seenCodes[$code] = true;
                foreach ($question['visible_if']['rules'] ?? [] as $ruleIndex => $rule) {
                    $this->validateVisibilityRule($validator, $rule, $earlier[$rule['question']] ?? null, "{$questionPath}.visible_if.rules.{$ruleIndex}");
                }

                $earlier[$question['key']] = $question;
            }
        }

        if (array_sum(array_map(fn (array $section): int => count($section['questions']), $sections)) > 200) {
            $this->error($validator, 'sections', 'too_many_questions');
        }
    }

    private function rememberKey(Validator $validator, array &$seen, string $key, string $path): void
    {
        if (isset($seen[$key])) {
            $this->error($validator, $path.'.key', 'duplicate_key');
        }

        $seen[$key] = true;
    }

    private function validateDestination(Validator $validator, array $destination, array $positions, int $position, string $path): void
    {
        if ($destination['type'] === 'section' && ($positions[$destination['key']] ?? -1) <= $position) {
            $this->error($validator, $path.'.key', 'later_section');
        }
    }

    private function validateBranches(Validator $validator, array $section, array $positions, int $position, string $path): void
    {
        $decider = collect($section['questions'])->firstWhere('key', '===', $section['decides_by']);
        $valid = $decider !== null && $decider['type'] === SurveyQuestionType::List->value
            && ($decider['is_required'] ?? false) && ($decider['visible_if'] ?? null) === null;

        if (! $valid && ($section['decides_by'] !== null || $section['branches'] !== [])) {
            $this->error($validator, $path.'.decides_by', 'invalid_decider');
        }

        $options = array_column($decider['options'] ?? [], 'code');
        $seen = [];

        foreach ($section['branches'] as $index => $branch) {
            $branchPath = "{$path}.branches.{$index}";
            if ($valid && ! in_array($branch['code'], $options, true)) {
                $this->error($validator, $branchPath.'.code', 'unknown_option');
            }

            if (isset($seen[$branch['code']])) {
                $this->error($validator, $branchPath.'.code', 'duplicate_branch');
            }

            $seen[$branch['code']] = true;
            $this->validateDestination($validator, $branch['to'], $positions, $position, $branchPath.'.to');
        }
    }

    private function validateVisibilityRule(Validator $validator, array $rule, ?array $source, string $path): void
    {
        if ($source === null) {
            $this->error($validator, $path.'.question', 'earlier_question');

            return;
        }

        $type = SurveyQuestionType::from($source['type']);
        if (($rule['row'] ?? null) !== null) {
            $this->error($validator, $path.'.row', 'unexpected_row');
        }

        if (! in_array($rule['operator'], $type->visibilityOperators(), true)) {
            $this->error($validator, $path.'.operator', 'invalid_operator');

            return;
        }

        $value = $rule['value'];
        $options = array_column($source['options'] ?? [], 'code');
        $valid = match ($rule['operator']) {
            'answered', 'not_answered' => $value === null,
            'any_of' => is_array($value) && array_is_list($value) && $value !== []
                && array_all($value, fn (mixed $code): bool => in_array($code, $options, true)),
            default => $type === SurveyQuestionType::FivePoint
                ? is_numeric($value) && in_array((float) $value, [1.0, 2.0, 3.0, 4.0, 5.0], true)
                : in_array($value, $options, true),
        };

        if (! $valid) {
            $this->error($validator, $path.'.value', 'invalid_rule_value');
        }
    }

    private function error(Validator $validator, string $path, string $key): void
    {
        $validator->errors()->add($path, __("surveys.validation.{$key}"));
    }
}
