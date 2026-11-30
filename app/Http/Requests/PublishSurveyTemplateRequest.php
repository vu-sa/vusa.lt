<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublishSurveyTemplateRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['revision' => ['required', 'integer', 'min:0']];
    }
}
