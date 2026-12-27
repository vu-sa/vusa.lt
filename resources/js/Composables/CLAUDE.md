# Composables - CLAUDE.md

## Breadcrumbs (public only)

`usePageBreadcrumbs()` from `useBreadcrumbsUnified.ts` sets the trail; `PublicLayout.vue` provides the state and `PublicBreadcrumbs.vue` renders it. Admin uses the shell tabs instead.

```ts
usePageBreadcrumbs(
  BreadcrumbHelpers.publicContent([
    BreadcrumbHelpers.createRouteBreadcrumb('Naujienos', 'newsArchive'),
    BreadcrumbHelpers.createBreadcrumbItem(article.title),
  ])
);
```

- Call it in setup, not on mount, so the trail is in the server HTML. An empty trail clears the previous page's.
- Phones shorten the trail with breakpoint classes, not a JS breakpoint, so hydration matches.

## HTTP calls

`apiRequest()` (`apiRequest.ts`, re-exported from `useApi.ts`) resolves for every status with `{ ok, status, headers, data, body, errors, meta }`, so conflict (409) and rate-limit (429) branches read the result instead of hand-rolling `fetch`. It unwraps `{ success, data }` only when present; pass `raw: true` for non-standard envelopes. Error toasts are opt-in (`showErrorToast`); a 419 always shows one session-expired toast.
