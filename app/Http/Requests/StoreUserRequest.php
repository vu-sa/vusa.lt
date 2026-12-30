<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasImageValidation;
use App\Rules\SafeUrl;
use App\Rules\SoftDeleteRules;
use App\Rules\UniqueAmongTrashed;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    use HasImageValidation;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required',
            'email' => ['required', 'email', UniqueAmongTrashed::of('users', 'email')],
            'facebook_url' => ['nullable', 'string', new SafeUrl],
            'phone' => 'nullable|string',
            ...$this->personPhotoRules('profile_photo_media', null),
            'pronouns' => ['nullable', 'array'],
            'pronouns.lt' => ['nullable', 'string', 'max:50'],
            'pronouns.en' => ['nullable', 'string', 'max:50'],
            'show_pronouns' => ['nullable', 'boolean'],
            'current_duties' => ['required', 'array', 'min:1', SoftDeleteRules::existsOpen('duties')],
            'current_duties.*' => ['string'],
        ];
    }

    /** @return array<string, string> */
    #[\Override]
    public function messages(): array
    {
        return ['current_duties.exists' => __('forms.helpers.institution_assignment_closed')];
    }
}
