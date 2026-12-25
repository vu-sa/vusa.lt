<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PreviewStudyProgramImportRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'registry' => ['nullable', 'required_without:admission_text', 'file', 'mimes:csv,txt', 'max:20480'],
            'admission_text' => ['nullable', 'required_without:registry', 'string', 'max:500000'],
        ];
    }
}
