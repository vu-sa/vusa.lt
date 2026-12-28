---
paths:
  - 'app/Http/Controllers/Public/**'
  - 'app/Http/Controllers/PublicController.php'
  - 'app/Providers/AppServiceProvider.php'
---

# Public page head

## Share the link for the language toggle
Public actions extending `PublicController` call `$this->shareOtherLangURL(...)` with the route and tenant parameters. Preserve the public context when switching, e.g. `/lt/dokumentai` ↔ `/en/documents` or `mif.vusa.lt/lt/` ↔ `mif.vusa.lt/en/`.

## Public-page <head> metadata goes through PublicController::applyPageHead()
Uses first-party laravel/head. Every `Public/*Controller` calls PublicController::applyPageHead(). Title suffixes are centralized there (derives " - <tenant>" automatically) — never hand-concatenate a suffix at a call site, pass titleSuffix: '...' to override or '' to suppress. Site-wide defaults live in Head::defaults() (AppServiceProvider::boot()). JSON-LD structured data is registered via `Head::schema()` — the site-wide `Organization` in `PublicController::applyPageHead()`, and page schemas in controllers and models (`News::toNewsArticleSchema()`, `Calendar::toEventSchema()`). Leave `@id` unset so schemas render separately instead of merging into one `@graph`, and end nullable strings with `?: null` in `->set()`, which skips `null` while Head refuses `''`. resources/views/app.blade.php renders @head (guarded to `Public/*` components) before @inertiaHead; resources/js/public.ts sets serverHead: true — no client-side <Head> anywhere in PublicLayout.vue. Admin (/mano) deliberately untouched, still uses client-side <Head :title> in AdminLayout.vue. Rules for titles, descriptions, canonicals and the rendered body: `.ai/rules/seo.md`.
