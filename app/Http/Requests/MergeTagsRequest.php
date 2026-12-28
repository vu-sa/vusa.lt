<?php

namespace App\Http\Requests;

use App\Models\Tag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MergeTagsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $target = $this->model('target_tag_id', Tag::class);
        $sourceIds = (array) $this->input('source_tag_ids', []);

        if (! $target) {
            return true;
        }

        if (! $this->user()->can('update', $target)) {
            return false;
        }

        $sources = $this->models('source_tag_ids', Tag::class);

        return $sources->every(fn (Tag $source): bool => $this->user()->can('delete', $source));
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'target_tag_id' => ['required', 'integer', Rule::exists('tags', 'id')->withoutTrashed()],
            'source_tag_ids' => 'required|array|min:1',
            'source_tag_ids.*' => ['required', 'integer', 'distinct', Rule::exists('tags', 'id')->withoutTrashed()],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    #[\Override]
    public function messages(): array
    {
        return [
            'target_tag_id.required' => trans('forms.validation.merge.target_required'),
            'target_tag_id.exists' => trans('forms.validation.merge.target_exists'),
            'source_tag_ids.required' => trans('forms.validation.merge.sources_required'),
            'source_tag_ids.min' => trans('forms.validation.merge.sources_min'),
            'source_tag_ids.*.exists' => trans('forms.validation.merge.sources_exist'),
        ];
    }
}
