<?php

namespace App\Http\Requests;

use App\Models\Institution;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** An archived predecessor is the usual case, so only being able to view it is required. */
class StoreInstitutionPredecessorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->institution());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'predecessor_id' => ['required', 'ulid', $this->linkablePredecessor(...)],
            'effective_on' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function predecessor(): Institution
    {
        return Institution::query()->findOrFail($this->validated('predecessor_id'));
    }

    private function institution(): Institution
    {
        /** @var Institution */
        return $this->route('institution');
    }

    private function linkablePredecessor(string $attribute, mixed $value, Closure $fail): void
    {
        $institution = $this->institution();
        $predecessor = Institution::query()->find($value);

        if ($predecessor === null || ! $this->user()->can('view', $predecessor)) {
            $fail(__('validation.exists', ['attribute' => __('Institucija')]));

            return;
        }

        $day = $this->date('effective_on')?->toDateString();
        $linkedThatDay = fn (string $relation): bool => $day !== null
            && $institution->{$relation}()->whereKey($predecessor->getKey())->wherePivot('effective_on', $day)->exists();

        // Merged, then split back links the same pair the other way round, but never on the same day.
        if ($predecessor->is($institution) || $linkedThatDay('successors')) {
            $fail(__('institutions.succession.own_predecessor'));
        } elseif ($linkedThatDay('predecessors')) {
            $fail(__('institutions.succession.already_linked'));
        }
    }
}
