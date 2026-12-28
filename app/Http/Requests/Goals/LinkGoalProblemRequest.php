<?php

namespace App\Http\Requests\Goals;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Linking says the goal works on the problem, so the goal's editors decide it; the problem stays
 * readable to everyone either way, and its own editors can still log steps on it.
 */
class LinkGoalProblemRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'problem_id' => ['required', 'string', Rule::exists('problems', 'id')->withoutTrashed()],
        ];
    }
}
