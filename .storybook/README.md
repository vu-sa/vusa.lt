# Storybook Setup & Configuration

Overview of Storybook 11 setup, architecture, and workflows in `vusa.lt`.

> **For AI Assistants**: See [CLAUDE.md](CLAUDE.md) for concise rules and [STORY_TEMPLATES.md](STORY_TEMPLATES.md) for copy-paste story templates.

## Overview

- **Storybook 11 (`@storybook/vue3-vite`)** with CSF 4 Factories (`defineMain`, `definePreview`, `preview.meta`, `meta.story`).
- **Server-side Vue Docgen (`vue-component-meta`)**: extracts TypeScript `defineProps`, `defineEmits`, `defineSlots`, and JSDoc automatically when `component:` (and `subcomponents:`) is set.
- **Global Autodocs** with Table of Contents (`docs.toc`) and Canvas Code panel (`docs.codePanel`).
- **Real-browser testing (`@storybook/addon-vitest` + Playwright Chromium)** via Vitest 5 (`npx vp run test:storybook`).
- **Accessibility checks (`@storybook/addon-a11y`)** fail every story that has a violation (`test: 'error'` in `preview.ts`).
- **ESLint integration** via `eslint-plugin-storybook` (`flat/recommended`) in `eslint.config.mjs`.

## Configuration Files

| File                           | Responsibility                                                                                                                                |
| ------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------- |
| `.storybook/taxonomy.ts`       | Sidebar order and group icons.                                                                                                                |
| `.storybook/main.ts`           | Story globs, addons, `staticDirs`, tag filters and Vite aliases for the mocks.                                                                |
| `.storybook/preview.ts`        | Global Vue properties, the decorator behind the Surface, Theme, Language and Background toolbars, `autodocs`, and project viewports.          |
| `.storybook/manager.ts`        | Sidebar icons, and the Surface and Background selects.                                                                                        |
| `.storybook/manager-head.html` | Hides Storybook's own sidebar icons where ours are drawn.                                                                                     |
| `.storybook/vitest.setup.ts`   | Fallback-only browser shims for Vitest browser mode (does not override real Chromium `matchMedia`).                                           |
| `.storybook/storybook.css`     | Surface wrapper transparency and inline-dialog styles for `.storybook-modal-container`.                                                       |
| `vitest.config.ts`             | `storybook` Vitest project running Playwright Chromium with matching `#storybook/preview`, `@inertiajs/vue3`, and `laravel-vue-i18n` aliases. |

## Tags

| Tag          | Effect                                               |
| ------------ | ---------------------------------------------------- |
| `variant`    | Out of the sidebar until the filter menu turns it on |
| `seasonal`   | The same, for Advent stories                         |
| `dark-check` | Never in the sidebar or Docs                         |
| `!autodocs`  | No Docs page, for full-screen record pages           |

`npx vp run test:storybook` runs all of them.

## Commands

Run all commands through Laravel Sail:

```bash
./vendor/bin/sail npx vp run storybook               # Dev server on http://localhost:6006
./vendor/bin/sail npx vp run storybook:build         # Static production build + docgen check
./vendor/bin/sail npx vp run test:storybook # Run all stories + play + a11y tests in Chromium
./dev/storybook-setup.sh                          # One-time Chromium install inside the Sail container
```
