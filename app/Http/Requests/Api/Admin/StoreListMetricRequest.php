<?php

namespace App\Http\Requests\Api\Admin;

use App\Services\ListMetricService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListMetricRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'list' => ['required', 'string', Rule::in(ListMetricService::LISTS)],
            'view' => ['required', 'string', Rule::in(ListMetricService::VIEWS)],
        ];
    }
}
