<?php

namespace App\Rules;

use App\Models\News;
use App\Models\Page;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Translation pairs must belong to the same tenant and have different languages.
 */
class ValidTranslationPair implements ValidationRule
{
    /**
     * @param  class-string<News|Page>  $modelClass
     */
    public function __construct(
        private readonly string $modelClass,
        private readonly string $lang,
        private readonly ?int $tenantId,
        private readonly ?int $excludeId = null,
        private readonly bool $checkTenant = true,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $counterpart = $this->modelClass::query()->find($value);

        if ($counterpart === null) {
            return;
        }

        if ($this->excludeId !== null && $counterpart->id === $this->excludeId) {
            $fail(__('editor.opposite_language'));

            return;
        }

        if ($this->checkTenant && $this->tenantId !== null && $counterpart->tenant_id !== $this->tenantId) {
            $fail(__('editor.same_tenant_pairing'));

            return;
        }

        if ($this->lang !== '' && $counterpart->lang === $this->lang) {
            $fail(__('editor.opposite_language'));
        }
    }
}
