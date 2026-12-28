<?php

namespace App\Http\Requests\Api\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnalyticsOverviewRequest extends FormRequest
{
    /** @var array<string, int> Supported periods, in days back from today. */
    public const array PERIODS = [
        '7d' => 7,
        '30d' => 30,
        '12m' => 365,
    ];

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'period' => ['nullable', 'string', Rule::in(array_keys(self::PERIODS))],
        ];
    }
}
