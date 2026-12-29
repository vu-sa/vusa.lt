---
paths:
  - 'resources/css/**/*.css'
---

# CSS files

## app.css split into partials — find content by area, not by grepping app.css
`resources/css/app.css` is now a thin entry that only `@import`s partials (still a single Tailwind build — no bundle-size split between admin/public, see below). Content lives in:
- `theme/base-tokens.css` — @custom-variant, radius @theme, brand @theme inline, brand/status/category/chart tokens
- `theme/design-tokens.css` — consolidated @theme inline (fonts, `vusa-*`/`status-*` colors, ui/chart mapping, animations)
- `theme/surface-palette.css` — the canvas/ink palette and typeface on `:root`/`.dark`, shared by every page
- `theme/season-tokens.css` — winter-season colour tokens and `@theme inline` season aliases
- `base/reset.css` — Tailwind v3 border-color compat, base h1-h4, .icon-inline, base layer
- `base/view-transitions.css` — View Transitions API rules
- `admin/surface.css` — admin-only rules (table numerals, progress bar, form field height, radius scale, label variables, `u-caps`)
- `admin/quiet.css` — quiet mode's fades (`useQuietMode`)
- `public/surface.css` — reader preferences, toasts and reduced motion (all pages)
- `public/typography.css` — .typography, .rc-prose(-editing), .rc-lead, `.rc-h-*`, `.rc-tag-*`
- `public/canvas.css` — .band-masthead, .rc-canvas grid, .rc-shell/.rc-aside, .rc-viewport
- `components/misc.css` — small standalone overrides
- `components/turtle-loader.css` — page-transition turtle loader and NProgress bar colour
- `components/seasonal.css` — seasonal decoration visibility and entrance transitions

Plain CSS outside `app.css` is loaded by its own importer: `admin/tour.css` via `admin.ts`, and `vendor/vue-flow.css` via `StructureGraph/StructureGraph.vue`. Don't move Tailwind `@theme` tokens into them, since only `app.css`'s import graph is a Tailwind entry point; a token declared outside it never compiles into a utility (e.g. `--font-mono`, though only admin may use it).
Vue Flow's own stylesheet arrives with that component in `@layer xyflow`; the `@layer` line at the top of `app.css` places it under the utilities, so keep it first.

## Rich content canvas: who makes the gap
`blockLayout.ts` decides it per block: `rc-flush` only for a full-width band (its own `py-*` is the gap), plus `rc-ground` when it has a tint or photo (64px from ordinary content). A bordered panel is neither, so a block component never sets its own `my-*`. `blockLayout.test.ts` covers the cases.

## Radius tokens stay out of `@theme inline`
The scale (`--radius-*`, `0px` by default; admin sets its own in `admin/surface.css`) lives in plain `@theme` in `theme/base-tokens.css`. An `inline` block bakes the value in at build time, so a scoped override does nothing.
