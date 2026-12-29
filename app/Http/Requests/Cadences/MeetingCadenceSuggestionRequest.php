<?php

namespace App\Http\Requests\Cadences;

use Illuminate\Foundation\Http\FormRequest;

class MeetingCadenceSuggestionRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['start_time' => ['required', 'date']];
    }
}
