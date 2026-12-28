<?php

namespace App\Http\Requests;

use App\Actions\Responsibilities\AssignableDutyTypes;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Support\Archive\ArchiveLock;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SyncTypeModelsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $type = $this->route('type');

        return ($type instanceof InstitutionType || $type instanceof DutyType)
            && ($this->user()?->can('update', $type) ?? false);
    }

    public function rules(): array
    {
        $relation = $this->route('type') instanceof InstitutionType ? 'institutions' : 'duties';

        return [
            'models' => ['present', 'array'],
            'models.*' => ['string', 'distinct', Rule::exists($relation, 'id')->withoutTrashed()],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $type = $this->route('type');

            if ((! $type instanceof DutyType && ! $type instanceof InstitutionType) || $validator->errors()->isNotEmpty()) {
                return;
            }

            $current = $type instanceof DutyType ? $type->duties()->pluck('duties.id') : $type->institutions()->pluck('institutions.id');
            $requested = collect($this->input('models', []));
            $changed = $requested->diff($current)->merge($current->diff($requested));

            if ($changed->isEmpty()) {
                return;
            }

            if ($type instanceof InstitutionType) {
                Institution::query()->whereKey($changed->all())->get()->each(ArchiveLock::authorize(...));

                return;
            }

            abort_unless(AssignableDutyTypes::allowsChanges($this->user(), [], [$type->id]), 403, __('types.assignment_forbidden'));

            foreach (Duty::query()->whereKey($changed->all())->with('tenants')->get() as $duty) {
                abort_unless($this->user()->can('update', $duty), 403);
            }
        }];
    }
}
