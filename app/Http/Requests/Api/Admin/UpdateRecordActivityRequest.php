<?php

namespace App\Http\Requests\Api\Admin;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateRecordActivityRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect($this->boolean('is_active') ? 'unarchive' : 'archive', $this->route('institution') ?? $this->route('duty'));
    }

    public function rules(): array
    {
        return ['is_active' => ['required', 'boolean']];
    }
}
