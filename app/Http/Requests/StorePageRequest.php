<?php

namespace App\Http\Requests;

use App\Enums\LocaleEnum;
use App\Http\Requests\Concerns\DropsRetiredPageLayout;
use App\Http\Requests\Concerns\HasImageValidation;
use App\Http\Requests\Concerns\ValidatesContentParts;
use App\Http\Requests\Concerns\ValidatesTenantScope;
use App\Models\Page;
use App\Rules\ValidPageParent;
use App\Rules\ValidTranslationPair;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StorePageRequest extends FormRequest
{
    use DropsRetiredPageLayout;
    use HasImageValidation;
    use ValidatesContentParts;
    use ValidatesTenantScope;

    /**
     * Get the validation rules that apply to the request.
     *
     * `can('create', Page::class)` is tenant-agnostic, so the `tenant_id` rule below is what
     * actually confines the page to a padalinys the user may create in.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->contentPartRules(),
            ...$this->imageMediaRules('featured_image_media', new Page, 'featured_image'),
            'content_version' => ['nullable', 'string', 'size:64'],
            'pairing_confirmation' => ['nullable', 'string', 'size:64'],
            'content.parts.*.key' => ['nullable', 'string', 'max:100'],
            'highlights' => ['nullable', 'array', 'max:3'],
            'highlights.*' => ['nullable', 'string', 'max:10000'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'title' => 'required|string|max:200',
            'lang' => ['required', new Enum(LocaleEnum::class)],
            'parent_id' => [
                'nullable', 'integer', Rule::exists('pages', 'id')->withoutTrashed(),
                new ValidPageParent(lang: (string) $this->input('lang'), tenantId: $this->filled('tenant_id') ? (int) $this->input('tenant_id') : null),
            ],
            'other_lang_id' => [
                'nullable', 'integer', Rule::exists('pages', 'id')->withoutTrashed(),
                new ValidTranslationPair(
                    modelClass: Page::class,
                    lang: (string) $this->input('lang'),
                    tenantId: $this->filled('tenant_id') ? (int) $this->input('tenant_id') : null,
                ),
            ],
            'is_active' => 'required|boolean',
            'show_table_of_contents' => ['boolean'],
            'show_title' => ['boolean'],
            'show_breadcrumbs' => ['boolean'],
            'tenant_id' => ['required', 'integer', 'exists:tenants,id', $this->tenantIdInAuthorizedScope('pages.create.padalinys')],
            'tags' => 'nullable|array',
            'tags.*' => ['integer', Rule::exists('tags', 'id')->withoutTrashed()],
        ];
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    public function messages(): array
    {
        return $this->contentPartMessages();
    }
}
