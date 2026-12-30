<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasImageValidation;
use App\Services\Media\PersonPhotos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Only the places that change: `used` puts the photo there, otherwise it is taken away. */
class UpdateOwnPhotoPlacesRequest extends FormRequest
{
    use HasImageValidation;

    public function authorize(PersonPhotos $photos): bool
    {
        return $photos->library($this->user())->whereKey($this->route('photo'))->exists();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'focal_point' => ['sometimes', ...$this->focalPointRules()],
            'profile' => ['sometimes', 'boolean'],
            'terms' => ['sometimes', 'array', 'max:200'],
            'terms.*.id' => ['required', 'string'],
            'terms.*.slot' => ['required', Rule::in(['photo', 'curator_lead_photo'])],
            'terms.*.used' => ['required', 'boolean'],
        ];
    }
}
