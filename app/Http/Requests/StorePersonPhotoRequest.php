<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasImageValidation;
use Illuminate\Foundation\Http\FormRequest;

class StorePersonPhotoRequest extends FormRequest
{
    use HasImageValidation;

    public function rules(): array
    {
        return $this->personPhotoRules('photo_media', null, upload: true);
    }
}
