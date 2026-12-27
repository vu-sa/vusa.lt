<?php

namespace App\Http\Requests;

use App\Models\LearningStep;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;

class ReorderLearningStepsRequest extends FormRequest
{
    /** @var Collection<int, LearningStep>|null */
    private ?Collection $resolvedSteps = null;

    /** Every step whose position is sent must be one the user may update. */
    public function authorize(): bool
    {
        $steps = $this->steps();

        return $steps->isNotEmpty()
            && $steps->count() === collect($this->input('steps', []))->unique()->count()
            && $steps->every(fn (LearningStep $step): bool => $this->user()->can('update', $step));
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'steps' => ['required', 'array', 'max:500'],
            'steps.*' => ['required', 'string', 'distinct'],
        ];
    }

    /** @return Collection<int, LearningStep> */
    public function steps(): Collection
    {
        $ids = collect($this->input('steps', []))->filter(fn (mixed $id): bool => is_string($id))->unique()->values();

        return $this->resolvedSteps ??= LearningStep::query()->with('audiences')->whereKey($ids)->get();
    }
}
