<?php

namespace App\Http\Requests;

use App\Actions\GenerateUniqueSlug;
use App\Enums\LocaleEnum;
use App\Enums\PageLayoutEnum;
use App\Http\Requests\Concerns\HasImageValidation;
use App\Http\Requests\Concerns\NormalizesLegacyPageLayout;
use App\Http\Requests\Concerns\ValidatesContentParts;
use App\Models\Page;
use App\Rules\SoftDeleteRules;
use App\Rules\UniqueAmongTrashed;
use App\Rules\ValidPageParent;
use App\Rules\ValidTranslationPair;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdatePageRequest extends FormRequest
{
    use HasImageValidation;
    use NormalizesLegacyPageLayout;
    use ValidatesContentParts;

    /**
     * Get the tenant the page belongs to, so permalink uniqueness is scoped
     * to that tenant instead of checked globally.
     */
    protected function getTargetTenantId(): ?int
    {
        return $this->page->tenant_id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->contentPartRules(),
            ...$this->imageMediaRules('featured_image_media', $this->page, 'featured_image'),
            'content_version' => [$this->is('api/*') ? 'required' : 'nullable', 'string', 'size:64'],
            'pairing_confirmation' => ['nullable', 'string', 'size:64'],
            'content.parts.*.key' => ['nullable', 'string', 'max:100'],
            'highlights' => ['nullable', 'array', 'max:3'],
            'highlights.*' => ['nullable', 'string', 'max:10000'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'title' => 'required|string|max:200',
            'lang' => ['required', new Enum(LocaleEnum::class)],
            'permalink' => [
                'sometimes', 'required', 'string', 'max:255', // matches the `pages.permalink` column width
                UniqueAmongTrashed::of('pages')->ignore($this->page->id)->where('tenant_id', $this->getTargetTenantId()),
                fn (string $attribute, mixed $value, Closure $fail) => $this->assertPermalinkNotReserved((string) $value, $fail),
                fn (string $attribute, mixed $value, Closure $fail) => $this->assertPermalinkNotRetiredByAnother((string) $value, $fail),
            ],
            'keep_old_url' => 'sometimes|boolean',
            'parent_id' => [
                'nullable', 'integer', SoftDeleteRules::existsLive('pages'),
                new ValidPageParent(
                    lang: (string) $this->input('lang', $this->page->lang),
                    tenantId: $this->page->tenant_id,
                    excludeDescendantsOf: $this->page->id,
                ),
            ],
            // `different:id` was inert — the payload has no `id` field — so a page
            // could be paired with itself. Compare against the route model instead.
            'other_lang_id' => [
                'nullable', 'integer', SoftDeleteRules::existsLive('pages'), Rule::notIn([$this->page->id]),
                new ValidTranslationPair(
                    modelClass: Page::class,
                    lang: (string) $this->input('lang', $this->page->lang),
                    tenantId: $this->page->tenant_id,
                    excludeId: $this->page->id,
                    checkTenant: $this->filled('other_lang_id') && (int) $this->input('other_lang_id') !== (int) $this->page->other_lang_id,
                ),
            ],
            'is_active' => 'required|boolean',
            'layout' => ['nullable', new Enum(PageLayoutEnum::class)],
            'show_table_of_contents' => ['boolean'],
            'show_title' => ['boolean'],
            'show_breadcrumbs' => ['boolean'],
            'tags' => 'nullable|array',
            'tags.*' => ['integer', SoftDeleteRules::existsLive('tags')],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('lang') || $validator->errors()->has('other_lang_id')) {
                return;
            }

            if ($this->has('other_lang_id') || $this->page->other_lang_id === null) {
                return;
            }

            $counterpart = Page::query()->find($this->page->other_lang_id);

            if ($counterpart !== null && $counterpart->lang === (string) $this->input('lang', $this->page->lang)) {
                $validator->errors()->add('lang', __('editor.opposite_language'));
            }
        });
    }

    /**
     * Reject typing a permalink that collides with a system route segment or an old PKP alias, while letting
     * existing pages save without forcing a rename when their permalink is unchanged.
     */
    private function assertPermalinkNotReserved(string $permalink, Closure $fail): void
    {
        if (blank($permalink) || $permalink === $this->page->permalink) {
            return;
        }

        if (GenerateUniqueSlug::isReservedForPages($permalink)) {
            $fail(__('validation.page_permalink_reserved'));
        }
    }

    /**
     * A permalink that's clear of the live `pages` table can still belong to a *different*
     * page's redirect history — see GenerateUniqueSlug::isRetiredByAnother(). Re-adopting this
     * record's *own* history is fine and excluded via $this->page->id.
     */
    private function assertPermalinkNotRetiredByAnother(string $permalink, Closure $fail): void
    {
        $tenantId = $this->getTargetTenantId();

        if (blank($permalink) || $tenantId === null) {
            return;
        }

        if (GenerateUniqueSlug::isRetiredByAnother(Page::class, $permalink, $tenantId, $this->page->id)) {
            $fail(__('validation.unique', ['attribute' => 'permalink']));
        }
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
