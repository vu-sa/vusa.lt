<?php

namespace App\Rules;

use App\Models\Page;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A page's parent must share its language (pages are one row per language, so an LT
 * page cannot hang off an EN one), belong to the same tenant, not be the page itself
 * or one of its own descendants (a cycle), and keep the chain to at most 3 levels.
 *
 * A missing/soft-deleted parent is left to the accompanying `exists` rule so the
 * error points at the real problem instead of one of these.
 */
class ValidPageParent implements ValidationRule
{
    private const int MAX_DEPTH = 3;

    public function __construct(
        private readonly string $lang,
        private readonly ?int $tenantId,
        private readonly ?int $excludeDescendantsOf = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $this->lang === '' || $this->tenantId === null) {
            return;
        }

        $parent = Page::query()->withTrashed()->find($value);

        // Laravel runs this rule even after `integer` failed, and find() on an array returns a collection.
        if (! $parent instanceof Page) {
            return;
        }

        $refusal = $this->refusalFor($parent, (int) $value);

        if ($refusal !== null) {
            $fail($refusal);
        }
    }

    private function refusalFor(Page $parent, int $parentId): ?string
    {
        return match (true) {
            $parentId === $this->excludeDescendantsOf => __('validation.page_parent_self'),
            $parent->lang !== $this->lang => __('validation.page_parent_lang_mismatch'),
            $parent->tenant_id !== $this->tenantId => __('validation.page_parent_tenant_mismatch'),
            $this->isDescendant($parentId) => __('validation.page_parent_cycle'),
            // A new child sits one level deeper than its parent.
            $this->depthOf($parent) >= self::MAX_DEPTH => __('validation.page_parent_too_deep'),
            default => null,
        };
    }

    private function isDescendant(int $parentId): bool
    {
        if ($this->excludeDescendantsOf === null) {
            return false;
        }

        $page = Page::query()->find($this->excludeDescendantsOf);

        return $page !== null && in_array($parentId, $page->descendantIds(), true);
    }

    /** Levels from the root (counted as 1) down to the page; counting stops once the cap is passed. */
    private function depthOf(Page $page): int
    {
        $depth = 1;

        for ($i = 0; $i < self::MAX_DEPTH && $page->parent_id !== null; $i++) {
            $page = Page::query()->withTrashed()->find($page->parent_id);

            if ($page === null) {
                break;
            }

            $depth++;
        }

        return $depth;
    }
}
