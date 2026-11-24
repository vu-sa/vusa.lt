<?php

namespace App\Http\Requests\Api\Admin;

use App\Actions\ResolveOrnamentKinds;
use App\Models\TreeOrnament;
use App\Support\OrnamentLooks;
use App\Support\TreeOutline;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveTreeOrnamentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', 'string', Rule::in(ResolveOrnamentKinds::ALL)],
            'color' => ['present', 'nullable', 'required_if:kind,bulb', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'second_color' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'finish' => ['sometimes', 'string', Rule::in(OrnamentLooks::all('finish'))],
            'cord' => ['sometimes', 'string', Rule::in(OrnamentLooks::all('cord'))],
            'border' => ['sometimes', 'string', Rule::in(OrnamentLooks::all('border'))],
            'string_length' => ['required', 'integer', 'between:'.TreeOrnament::MIN_STRING_LENGTH.','.TreeOrnament::MAX_STRING_LENGTH],
            'x' => ['required', 'numeric', 'between:0,1'],
            'y' => ['required', 'numeric', 'between:0,1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('kind') !== 'bulb' && $this->input('color') !== null) {
                $validator->errors()->add('color', __('season-tree.color_bulb_only'));
            }

            if ($this->input('kind') !== 'bulb' && $this->input('second_color') !== null) {
                $validator->errors()->add('second_color', __('season-tree.color_bulb_only'));
            }

            if ($this->input('finish', 'plywood') !== 'plywood' && ! in_array($this->input('kind'), ResolveOrnamentKinds::LOGOS, true)) {
                $validator->errors()->add('finish', __('season-tree.finish_logo_only'));
            }

            if (! $validator->errors()->has('x') && ! $validator->errors()->has('y')
                && ! TreeOutline::contains(round((float) $this->input('x'), 5), round((float) $this->input('y'), 5))) {
                $validator->errors()->add('x', __('season-tree.outside_outline'));
            }
        });
    }
}
