<?php

namespace App\Http\Requests\Api\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ToggleTreeOrnamentHeartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->route('treeOrnament')->user_id !== $this->user()->id;
    }

    public function rules(): array
    {
        return [];
    }
}
