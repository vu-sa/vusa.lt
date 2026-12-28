<?php

namespace App\Http\Requests;

use App\Actions\GenerateUniqueSlug;
use App\Models\News;
use App\Rules\SoftDeleteRules;
use App\Rules\UniqueAmongTrashed;
use App\Rules\ValidTranslationPair;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

class UpdateNewsRequest extends NewsRequest
{
    /**
     * Get the tenant the news item belongs to, so permalink uniqueness is scoped
     * to that tenant instead of checked globally.
     */
    protected function getTargetTenantId(): ?int
    {
        return $this->news->tenant_id;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    #[\Override]
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'permalink' => [
                'required', 'string', 'max:255', // matches the `news.permalink` column width
                UniqueAmongTrashed::of('news', 'permalink')->ignore($this->news->id)->where('tenant_id', $this->getTargetTenantId()),
                fn (string $attribute, mixed $value, Closure $fail) => $this->assertPermalinkNotRetiredByAnother((string) $value, $fail),
            ],
            'keep_old_url' => 'sometimes|boolean',
            'short' => 'nullable|string',
            'lang' => 'required|in:lt,en',
            'other_lang_id' => [
                'nullable', 'integer', SoftDeleteRules::existsLive('news'), Rule::notIn([$this->news->id]),
                new ValidTranslationPair(
                    modelClass: News::class,
                    lang: (string) $this->input('lang', $this->news->lang),
                    tenantId: $this->news->tenant_id,
                    excludeId: $this->news->id,
                    checkTenant: $this->filled('other_lang_id') && (int) $this->input('other_lang_id') !== (int) $this->news->other_lang_id,
                ),
            ],
            'content_version' => [$this->is('api/*') ? 'required' : 'nullable', 'string', 'size:64'],
        ]);
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('lang') || $validator->errors()->has('other_lang_id')) {
                    return;
                }

                if ($this->has('other_lang_id') || $this->news->other_lang_id === null) {
                    return;
                }

                $counterpart = News::query()->find($this->news->other_lang_id);

                if ($counterpart !== null && $counterpart->lang === (string) $this->input('lang', $this->news->lang)) {
                    $validator->errors()->add('lang', __('editor.opposite_language'));
                }
            },
        ];
    }

    /**
     * A permalink that's clear of the live `news` table can still belong to a *different*
     * article's redirect history — see GenerateUniqueSlug::isRetiredByAnother(). Re-adopting this
     * record's *own* history is fine and excluded via $this->news->id.
     */
    private function assertPermalinkNotRetiredByAnother(string $permalink, Closure $fail): void
    {
        $tenantId = $this->getTargetTenantId();

        if (blank($permalink) || $tenantId === null) {
            return;
        }

        if (GenerateUniqueSlug::isRetiredByAnother(News::class, $permalink, $tenantId, $this->news->id)) {
            $fail(__('validation.unique', ['attribute' => 'permalink']));
        }
    }
}
