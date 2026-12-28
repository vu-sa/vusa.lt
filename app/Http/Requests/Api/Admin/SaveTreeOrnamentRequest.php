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

    #[\Override]
    protected function prepareForValidation(): void
    {
        foreach (['color', 'second_color'] as $field) {
            $color = $this->input($field);

            if (is_string($color)) {
                $this->merge([$field => strtolower($color)]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', 'string', Rule::in(ResolveOrnamentKinds::ALL)],
            'color' => ['present', 'nullable', 'required_if:kind,bulb,bulb-vusa', 'string', 'regex:/^(#[0-9a-fA-F]{6}|rainbow)$/'],
            'second_color' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'finish' => ['sometimes', 'string', Rule::in(OrnamentLooks::all('finish'))],
            'cord' => ['sometimes', 'string', Rule::in(OrnamentLooks::all('cord'))],
            'border' => ['sometimes', 'string', Rule::in(OrnamentLooks::all('border'))],
            'string_length' => ['required', 'integer', 'between:'.TreeOrnament::MIN_STRING_LENGTH.','.TreeOrnament::MAX_STRING_LENGTH],
            'x' => ['required', 'numeric', 'between:0,1'],
            'y' => ['required', 'numeric', 'between:0,1'],
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateColors($validator);
                $this->validateFinishAndPlacement($validator);
            },
        ];
    }

    private function validateColors(Validator $validator): void
    {
        $kind = $this->input('kind');
        $color = $this->input('color');

        if (! in_array($kind, ['bulb', 'bulb-vusa'], true) && $color !== null) {
            $validator->errors()->add('color', __('season.tree_errors.color_bulb_only'));
        }

        if ($kind === 'bulb-vusa' && ! $validator->errors()->has('color')
            && ! in_array($color, ResolveOrnamentKinds::VUSA_BAUBLE_COLORS, true)) {
            $validator->errors()->add('color', __('season.tree_errors.color_vusa_bauble'));
        }

        if (($kind !== 'bulb' || $color === 'rainbow') && $this->input('second_color') !== null) {
            $validator->errors()->add('second_color', __('season.tree_errors.color_bulb_only'));
        }
    }

    private function validateFinishAndPlacement(Validator $validator): void
    {
        if ($this->input('finish', 'plywood') !== 'plywood' && ! in_array($this->input('kind'), ResolveOrnamentKinds::LOGOS, true)) {
            $validator->errors()->add('finish', __('season.tree_errors.finish_logo_only'));
        }

        if (! $validator->errors()->has('x') && ! $validator->errors()->has('y')
            && ! TreeOutline::contains(round((float) $this->input('x'), 5), round((float) $this->input('y'), 5))) {
            $validator->errors()->add('x', __('season.tree_errors.outside_outline'));
        }
    }
}
