<?php

namespace App\Http\Requests\Api\Admin;

use App\Services\CityWeather;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShowSeasonWeatherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'city' => ['sometimes', 'string', Rule::in(array_keys(CityWeather::CITIES))],
        ];
    }
}
