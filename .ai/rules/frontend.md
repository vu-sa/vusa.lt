---
paths:
  - 'resources/js/**'
---

# Frontend

## What blocks a pull request
| Check | Covers |
|---|---|
| `npx vp run typecheck` | new type errors (AGENTS.md, "Development Commands") |
| `npx vp run lint` | Oxlint (`lint.config.ts`) and ESLint (`eslint.config.mjs`): promises, unused code, import tiers, HTTP calls, untranslated text, unused props and events, tests without assertions, admin styling, form buttons, icon sets, `v-html` comments, width queries, native date inputs, Inertia mocks |
| `npx vp fmt --check` | Oxfmt (`fmt.config.ts`) over TS, Vue, CSS, Markdown, JSON and YAML, not agent docs |
| Vitest and Storybook | specs reached by the change, and every story with its accessibility check |

Bump `vite-plus` together with its `vite` and `vitest` overrides in `package.json`.

## Adding and removing lint rules
Add a rule only when the mistake happened twice (once for security or lost data), types, tests and the formatter miss it, and most reports are worth fixing. It blocks from day one, existing cases fixed; no warnings. A custom rule is only for what is ours alone; its message says what to do instead.
Remove one disabled more than obeyed, covered elsewhere, or with its target gone. Review at linter upgrades.
A page prop nothing reads goes from the controller too: undeclared, it lands in the HTML.

## One HTTP convention
- JSON calls to our own endpoints → `useApi` (reactive read), `useApiMutation` (one fixed action) or `apiRequest()` (imperative: any URL, concurrent, `FormData`, `keepalive`, status-aware) from `@/Composables/useApi`.
- A form with bound fields and validation errors outside page navigation → Inertia `useHttp`.
- Raw `fetch`, XHR or VueUse `useFetch` only for the lint allowlist: Typesense, external services, static files and upload progress.

## TypeScript and route helpers
Prefer concrete types or `unknown`, and replace nearby `any` when the shape is known. Import `ApiResponse<T>` from `@/Types/api.d`. Globals include `PaginatedModels<T>`, `CalendarEventForm` and `InstitutionForm`. Use Ziggy's `route()`.
Use JSDoc for non-obvious behaviour, deprecations and external workarounds, not signature details.
Page props mirror the PHP presenter's shape exactly in a local interface, not `App.Entities.*`; a redacted vs full union is a discriminated union. A shared component takes what all its callers pass.

## Icons follow their surface
Lucide (`@lucide/vue`) for admin, Fluent (`~icons/fluent/x24-regular`) for public, Simple Icons (`~icons/simple-icons/facebook`) for brand logos, `@iconify/vue` for a name supplied at runtime, and `@/Components/icons` for model icon lookups in admin code.

## Utility classes stay with the component
Group long class lists in arrays by purpose. Reserve `@apply` for cases such as line clamping and keyframes. Use theme-aware tokens or pair colour overrides with their `dark:` variants.

## Decoration that never ends runs on the shared clock
Draw it with `useEffectFrames` (30 times a second for the whole page, 60 when the person picks smooth animations; `every: 3` for slow drifts) and step endless CSS animations with `useSteppedAnimations`. A single one left to itself, however small, makes Firefox put the whole window together at the screen's rate. No full-screen `mix-blend-mode` or window-sized canvas above 1×: both are redone with every snowflake.

## Dates have one formatter
Dates go through `Utils/dateTime.ts` / `useDateFormatter`: relative when near (short form, „prieš 2 d.“), absolute in tables and record facts, Europe/Vilnius. Pass backend strings straight in: `parseDate` reads a zone-less `Y-m-d H:i` as Vilnius time, where `new Date()` uses the browser's zone. Date-only values use `formatNearDate(…, { granularity: 'day' })`; shapes the named formatters lack use `formatDateWith`. Picker output goes back through `toNaiveDateTimeString`.

## Clear Inertia form dirtiness before a deliberate visit
With an unsaved-changes guard, call `form.defaults()` before `form.submit()` or `router.visit()`. It clears `isDirty` synchronously; `form.defaults(data)` does so only after the router's `before` event.

## A page that saves by itself
Several autosaving forms on one page share a `createSaveQueue()`: Inertia drops the visit in flight when another starts. Guard the exits with `useSaveBeforeLeaving` and `UnsavedLeaveDialog`.

## Saves on a page with deferred props pass `except`
A save that redirects `back()` drops deferred props, so skeletons return, the page shortens and `preserveScroll` loses its place. Pass `except: [<deferred keys the request can't change>]`. Precedent: `useAgendaItemAutosave(..., ['goalLinks'])` in `ShowAgendaItem.vue`.
