<?php

namespace App\Http\Requests;

use App\Actions\GetAttachableMeetingInstitutions;
use App\Models\Meeting;
use App\Rules\SoftDeleteRules;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AttachMeetingInstitutionRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->meeting());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'institution_id' => [
                'required',
                'ulid',
                SoftDeleteRules::existsOpen('institutions'),
                Rule::in(GetAttachableMeetingInstitutions::execute($this->user(), $this->meeting())->modelKeys()),
                // Attaching one twice would create a duplicate pivot row.
                Rule::notIn($this->meeting()->institutions()->pluck('institutions.id')->all()),
            ],
        ];
    }

    protected function meeting(): Meeting
    {
        /** @var Meeting $meeting */
        $meeting = $this->route('meeting');

        return $meeting;
    }
}
