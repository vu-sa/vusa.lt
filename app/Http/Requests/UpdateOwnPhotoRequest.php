<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasImageValidation;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOwnPhotoRequest extends FormRequest
{
    use HasImageValidation;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = $this->personPhotoRules('profile_photo_media', $this->user());
        array_unshift($rules['profile_photo_media'], 'present');

        return $rules;
    }
}
