<?php

namespace App\Http\Requests\Api\Admin;

use App\Services\SeasonTreePicture;
use App\Support\Season;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveTreePictureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'picture' => ['required', 'file', 'mimes:jpg', 'max:3072', Rule::dimensions()->width(SeasonTreePicture::WIDTH)->height(SeasonTreePicture::HEIGHT)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! app(Season::class)->treeIsOpen((int) $this->route('year'))) {
                $validator->errors()->add('year', __('season.tree_errors.closed'));
            }
        });
    }
}
