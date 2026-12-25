# Storybook Setup & Configuration

Overview of Storybook 11 setup, architecture, and workflows in `vusa.lt`.

> **For AI Assistants**: See [CLAUDE.md](CLAUDE.md) for concise rules and [STORY_TEMPLATES.md](STORY_TEMPLATES.md) for copy-paste story templates.

## Overview

- **Storybook 11 (`@storybook/vue3-vite`)** with CSF 4 Factories (`defineMain`, `definePreview`, `preview.meta`, `meta.story`).
- **Server-side Vue Docgen (`vue-component-meta`)**: extracts TypeScript `defineProps`, `defineEmits`, `defineSlots`, and JSDoc automatically when `component:` (and `subcomponents:`) is set.
- **Global Autodocs** with Table of Contents (`docs.toc`) and Canvas Code panel (`docs.codePanel`).
- **Real-browser testing (`@storybook/addon-vitest` + Playwright Chromium)** via Vitest 5 (`npm run test:storybook`).
- **Accessibility checks (`@storybook/addon-a11y`)** fail every story that has a violation (`test: 'error'` in `preview.ts`).
- **ESLint integration** via `eslint-plugin-storybook` (`flat/recommended`) in `eslint.config.mjs`.

## Configuration Files

| File | Responsibility |
|---|---|
| `.storybook/main.ts` | `defineMain` config: story globs, addons (`a11y`, `docs`, `vitest`), `staticDirs`, custom tag filters (`seasonal`, `dark-check`), `storySorts` (`Shared` → `Public` → `Admin`), and Vite aliases (`@`, `#storybook/preview`, `@inertiajs/vue3`, `laravel-vue-i18n`). |
| `.storybook/preview.ts` | `definePreview` config: global Vue properties (`$t`, `$tChoice`, `route`, live `$page` getter), Surface/Theme decorator, `initialGlobals`, global `autodocs`, `docs.toc`/`codePanel`, and project viewports (`390`/`820`/`1180`/`1440`). |
| `.storybook/manager.ts` | Sidebar configuration (`showRoots: true`), Surface on `Shared/` stories, and Background (Plain, Winter sky, or Winter sky, snowing) on `Admin/` stories. |
| `.storybook/vitest.setup.ts` | Fallback-only browser shims for Vitest browser mode (does not override real Chromium `matchMedia`). |
| `.storybook/storybook.css` | Surface wrapper transparency and inline-dialog styles for `.storybook-modal-container`. |
| `vitest.config.ts` | `storybook` Vitest project running Playwright Chromium with matching `#storybook/preview`, `@inertiajs/vue3`, and `laravel-vue-i18n` aliases. |

## Sidebar Organization & Tags

Stories are grouped into three roots ordered by `storySorts` in `.storybook/main.ts`:

1. **`Shared/`** — `Brand/*` and shared widgets (`StartFmPlayer`). Only these stories show the Surface select; it is locked where a story pins one surface.
2. **`Public/`** — `vusa.lt` components (`Design tokens`, `Base`, `Chrome`, `Blocks`, `News`, `FeedbackPopover`), pinned to `globals: { surface: 'public' }`.
3. **`Admin/`** — Mano VU SA (`Design tokens`, `Surface`, `Shell`, `Pages`, `Collections`, `Action window`, `Patterns`, `Forms`, `Features`, `Record pages`, `Seasons`), pinned to `globals: { surface: 'admin' }` unless a story shows the public side (Turtle loader).

Custom tags configured in `.storybook/main.ts`:

- `seasonal` — Applied to `Admin/Seasons/*`. Excluded from the sidebar by default (`defaultFilterSelection: 'exclude'`); toggle in the sidebar filter menu whenever working on Advent features.
- `dark-check` — Hidden from the sidebar and Docs (`hideFromSidebar`, `hideFromAutodocs`), but still executed by `npm run test:storybook` so axe verifies dark-mode contrast without cluttering the catalogue.
- `record-page` + `!autodocs` — Applied to full-screen `Admin/Record pages/*` stories.

## Mocks (`resources/js/mocks/`)

- `resources/js/mocks/inertia.storybook.ts` — `usePage`, `router`, `useForm`, `useHttp` backed by `storybook/test` `fn()`, plus stub `Link`, `Head` and `Deferred` components.
- `resources/js/mocks/withPageProps.ts` — Decorator helper (`decorators: [withPageProps({ ... })]`) that sets `$page.props` consistently across Canvas, Docs, and Vitest.
- `resources/js/mocks/i18n.ts` — Lithuanian translations from generated `lang/*.json` catalogues.
- `resources/js/mocks/route.ts` — Predictable Ziggy `route()` mock.

## Commands

Run all commands through Laravel Sail:

```bash
./vendor/bin/sail npm run storybook               # Dev server on http://localhost:6006
./vendor/bin/sail npm run storybook:build         # Static production build + docgen check
./vendor/bin/sail npm run test:storybook -- --run # Run all stories + play + a11y tests in Chromium
./dev/storybook-setup.sh                          # One-time Chromium install inside the Sail container
```
