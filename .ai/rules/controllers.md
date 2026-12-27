---
paths:
  - 'app/Http/Controllers/**'
---

# Controllers

## API controllers share the response envelope
Extend `App\Http\Controllers\Api\ApiController`, which uses `ApiResponses`. Admin API controllers live in its `Admin` namespace.
Success is `{ success: true, data, message?, meta? }`, an error `{ success: false, message, errors?, code? }`.

## Validation and input go through a Form Request
Any method that reads a request field type-hints a Form Request, `create()`/`edit()` prefills and page-load flags included. A plain `Request` serves only `->user()`, `->session()`, headers and `->route()`. `ValidationConventionTest` enforces both.
- When adding one, check what the controller *persists*, not just what it validated.
- `Store*`/`Update*`/`Index*` sit flat in `app/Http/Requests`, or in a sub-namespace when a controller owns a cluster (`Files/`, `Approvals/`, `Api/Admin/`). Shared rules go on an abstract parent (`CalendarRequest`, `ProblemRequest`).
- Rules for a page-load prefill stay lenient (`nullable`, a type, a length), and the controller ignores an id the user cannot use (`ShowAdminHomeRequest`): a link from an email must not become a validation error.
- Query strings carry booleans as `"true"`/`"false"`, which the `boolean` rule rejects. Normalize with `Concerns\NormalizesBooleanFlags` and read `$request->safe()->boolean()`.

## Read `validated()` / `safe()`, never raw input
On a `FormRequest`, `except()` and `only()` still return **raw** input, so unvalidated fields reach `fill()`. Use `$request->safe()->except([...])` / `->only([...])` and `$request->validated('key')`. A field without a rule gets a rule.
For a manual filter before TanStack filters, check `$request->safe()->filled('field')` and pass `$request->validated('field')`.
For tenant choices on create or edit, call `GetTenantsForUpserts::execute($request->user(), $permission, $authorizer)`.

## Keep the order of checks
`authorize()` runs before `rules()`, and both run before the controller body, so an unauthorized caller gets 403 rather than 422. A guard that must fire before a *rule* goes in `prepareForValidation()`, as the closed-poll abort in `StoreCommentPollVoteRequest`.

## Index listings use the BaseIndexRequest helpers
Read `getSorting()`, `getFilters()`, `getPerPage()` and `getShowDeleted()`; reading raw input skips the `max:100` cap. Override `protected int $defaultPerPage` for another page size.

## A route segment used in a query needs an allowlist
A free `{model}` segment once reached a `LIKE`, where `%` matched every permission. Constrain it against something real.

## Render Inertia pages with `Inertia::render()` at the return
Wayfinder types props by reading that call statically, so no helper may forward `$component, $props`. Build props in presenters (`.ai/rules/payloads.md`) and keep the render call in the action.

## Authorize with `#[Authorize]` on the method; a Form Request only when it needs input
A check on a class or a route-bound model is `#[Authorize('update', 'news')]`. A Form Request's `authorize()` holds only checks on request input, and the method gets `// Authorized in XRequest: <why>.` `RouteAuthorizationCoverageTest` enforces both.

When you delete a Form Request's `authorize()`, add the attribute to **every** controller using that request or a subclass: `ContentEditorApiController` shares `StoreNewsRequest` with `NewsController`.
