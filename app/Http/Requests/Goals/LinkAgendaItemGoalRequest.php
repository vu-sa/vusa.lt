<?php

namespace App\Http\Requests\Goals;

use App\Models\Goal;
use App\Support\Archive\ArchiveLock;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Linking writes a step onto the goal, so the goal's editors decide it; the agenda item only has
 * to be one the user can open.
 */
class LinkAgendaItemGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('agendaItem');
        ArchiveLock::authorize($item);

        if (! $this->user()->can($item->is_private ? 'view' : 'viewSummary', $item)) {
            return false;
        }

        $goal = $this->model('goal_id', Goal::class);

        // An unknown goal is the `exists` rule's to report, not a 403.
        return $goal === null || $this->user()->can('update', $goal);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'goal_id' => ['required', 'string', 'exists:goals,id'],
        ];
    }
}
