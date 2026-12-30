<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasImageValidation;
use App\Models\Pivots\Dutiable;
use App\Policies\DutiablePolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateOwnTermPhotosRequest extends FormRequest
{
    use HasImageValidation;

    public function authorize(): bool
    {
        $term = $this->route('dutiable');

        return $term instanceof Dutiable && app(DutiablePolicy::class)->updateOwnPhotos($this->user(), $term);
    }

    public function rules(): array
    {
        /** @var Dutiable $term */
        $term = $this->route('dutiable');

        return $this->termPhotoRules('', $this->user(), $term->duty);
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach (array_diff(array_keys($this->all()), ['photo_media', 'curator_lead_photo_media', '_token', '_method']) as $field) {
                $validator->errors()->add($field, __('validation.prohibited', ['attribute' => $field]));
            }
        }];
    }
}
