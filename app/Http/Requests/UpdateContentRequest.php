<?php

namespace App\Http\Requests;

use App\Enums\LocaleEnum;
use App\Http\Requests\Concerns\ValidatesContentParts;
use App\Models\Tenant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateContentRequest extends FormRequest
{
    use ValidatesContentParts;

    protected function formBlockPartsPath(): string
    {
        return 'parts';
    }

    protected function formBlockContentId(): ?int
    {
        $tenant = $this->route('tenant');

        return $tenant instanceof Tenant
            ? $tenant->homepageContents()->where('locale', $this->input('locale'))->value('content_id')
            : null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'locale' => ['required', new Enum(LocaleEnum::class)],
            ...$this->contentPartRules('parts'),
            // An empty homepage falls back to the tenant's LT page or main tenant's homepage.
            'parts' => 'present|array',
        ];
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    public function messages(): array
    {
        return $this->contentPartMessages('parts');
    }
}
