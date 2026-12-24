<?php

namespace App\Http\Requests\Files;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** Each file needs its directory's view permission, checked after its path is normalised. */
class ArchiveFilesRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'paths' => 'required|list|min:1|max:200',
            'paths.*' => 'required|string|distinct',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'paths.required' => __('files.validation.paths_required'),
            'paths.max' => __('files.validation.paths_max'),
        ];
    }
}
