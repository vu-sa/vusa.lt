<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesSurveyTree;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SyncSurveyQuestionsRequest extends FormRequest
{
    use ValidatesSurveyTree;

    public function rules(): array
    {
        return [...$this->treeRules(), 'revision' => ['sometimes', 'integer', 'min:0']];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [$this->validateTree(...)];
    }
}
