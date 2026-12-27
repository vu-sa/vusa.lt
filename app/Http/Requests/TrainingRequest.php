<?php

namespace App\Http\Requests;

use App\Models\Training;
use App\Policies\TrainingPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TrainingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $training = $this->route('training');

        return $this->user()->can($training instanceof Training ? 'update' : 'create', $training ?? Training::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'array:lt,en'],
            'title.lt' => ['required', 'string', 'max:255'],
            'title.en' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'array:lt,en'],
            'description.*' => ['nullable', 'string', 'max:20000'],
            'date' => ['required', 'date'],
            'links' => ['present', 'array', 'max:20'],
            'links.*' => ['array:label,url'],
            'links.*.label' => ['required', 'string', 'max:120'],
            'links.*.url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $ability = $this->route('training') ? 'update' : 'create';
            abort_unless(app(TrainingPolicy::class)->target($this->user(), $validator->validated()['tenant_id'] ?? null, $ability), 403);
        }];
    }
}
