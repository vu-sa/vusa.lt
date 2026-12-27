---
paths:
  - 'app/Services/**/*Presenter.php'
  - 'app/Http/Resources/**'
  - 'app/Http/Controllers/**'
---

# Page payloads

Laravel Wayfinder will read page props from the PHP statically, so it can only type what the PHP declares. References: `NewsArticlePresenter` (public) and `MeetingPresenter` / `MeetingPanelPresenter` / `AgendaItemPresenter` (admin).

## Two mechanisms: presenters for pages, Resources for API rows
A page you touch gets its props from a presenter. No new page-prop Resources, `toArray()` spreads or inline `->map(fn …)` in a render action: `PagePayloadConventionTest` lists the holdouts, and the list only shrinks. An API controller sharing a page's payload calls the same presenter.

## A payload is a static presenter method with an exact `@return` shape
`app/Services/<Domain>/<Thing>Presenter.php`, `@return array{key: type, …}` or `list<array{…}>`. Build the array key by key from typed expressions. Analysis loses `...$model->toArray()`, `->only()` and untyped `->map(fn …)` closures, so loop, or map inside the presenter under a declared shape.

## Declare what the schema says, not what you expect
Check nullability with `sail artisan db:table <table>` and the casts. A nullable `array` cast is `array<…>|null`. Avoid optional members (`key?:`), which the analyser mishandles; use `T|null`.

## Enums are instances, translations are explicit
- Return the enum instance and declare its class (`kind: MeetingKind|null`); literal unions collapse to `string`.
- Public and read payloads expose a translatable field as the current-locale `string`, admin edit payloads as `array{lt: string, en: string}`, never `array|string`.

## Keep the render call literal and unchained
Assign `$response`, call `$response->withViewData(...)`, then return it. Deferred and optional props call a presenter inside the closure, with **no** return type on it: a declared `array` makes the prop `unknown[]`.

## Load payloads when the page needs them
Inertia props serve the initial render, history-bound state and `router.reload`; `useApi` serves on-demand refreshes, polling and data shared across components. Send the shell and useful overview data first, defer large non-default panels with `Inertia::defer()` in groups, and use `WhenVisible` below the fold. Keep dashboard payloads compact.

## Test the shape on the PHP side
Assert keys and types with `assertInertia(...)->whereType(...)` for every variant, privacy and locale included. Assert deferred props are absent at first, then load them with `loadDeferredProps()`. The Vue side is in `.ai/rules/frontend.md`.
