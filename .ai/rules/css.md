---
paths:
  - 'resources/css/app.css'
  - 'resources/css/**/*.css'
  - 'resources/js/**/*.vue'
---

# Css

## Public surface: --brand vs --accent, --ink, radius trap
- `--accent` is shadcn's hover/muted surface (`focus:bg-accent` on dropdown items) — never repurpose it as the brand colour. Ghost buttons hover with a translucent ink tint (`bg-foreground/[0.07]` + `backdrop-blur-sm`), not `--accent`: an opaque paper fill shows as a block over the winter sky or any tinted band. Brand red (light) / amber (dark) lives in `--brand` / `--brand-fill` / `--brand-foreground` (`text-brand`, `bg-brand-fill`).
- `--brand` turns amber in the dark theme. For amber in both themes (dots, marks, never text on paper) use `bg-brand-amber`; for red in both, `bg-brand-fixed`.
- `--ink` (`:root`) is the fixed-dark ground for surfaces that lay white type over a photo — hero, mega-menu featured card, calendar scrims. Deliberately NOT theme-swapped (stays dark in light mode too, since the scrim is what keeps the copy legible). Use `bg-ink` / `from-ink` / `via-ink`, never raw `black` / `zinc-900`, for that treatment.
- The radius scale (`--radius-*`, `0px` by default; admin sets a small scale in `admin/surface.css`) lives in plain `@theme` in `theme/base-tokens.css`, not `@theme inline`. An `inline` block precomputes the value into a literal at build time, so a scoped override of the same var does nothing. `rounded-full` is a literal too and survives the zeroed scale regardless; override it explicitly with `rounded-none` per component (`Avatar` is the recurring offender).
- For `dark:` specificity when overriding shared `ui/` primitives, see `.ai/rules/public.md`.

## Surfaces: one palette, `data-surface` only for real differences
`data-surface="public|admin"` on `<html>` does not scope the palette — palette, toasts, a11y and reduced motion are global. Scope a rule to it only when the surfaces genuinely differ: public prose colour (`public/typography.css`, kept off the admin Tiptap editor, so rich-content previews stamp `data-surface="public"`), Vue Flow borders, admin table numerals, the progress bar, and the admin radius scale and label variables (`--label-weight`, `--caps-tracking`) — each reset under a nested `[data-surface="public"]` preview. Don't stamp it on popovers or wrappers to "get the public palette" — they already have it.

## Named surfaces: pick by what the element is
Utilities in `theme/surface-palette.css`, values per site in `admin/surface.css`; blur and the solid high-contrast version are built in. Never a one-off fill such as `bg-card/60` or `bg-secondary/40`. All of them side by side: the `Surfaces` story.
- `bg-field`: typed or picked in. `u-control`: pressed (outline button, filter, sort, chip, row action); `u-control-ground` for a toggle's frame. `u-panel`: a box on the page (`PANEL_CLASS` clips it, `u-panel-ground` is its glass alone). `u-inset`: a quiet area inside a box or overlay. `u-tag`: a tag that names a unit, count or property (`Badge secondary`); a tag that judges keeps its status tint. Messages: `Alert` variants or `RecordAlert`, both on `noticeToneClass`. Menus, sheets and the selection bar stay solid `bg-popover`.
- Menus, selects, comboboxes, popovers and hover cards take panel, row, label and motion from `ui/menu`; a caller sets width, height and indent (`pl-*`). Hover is neutral, brand marks the current row (`aria-current`), a dangerous row is `variant="destructive"`. `admin-redesign/no-menu-restyle` blocks the rest; the `Admin/Patterns/Menu` story shows every row.
- Loading: `ui/skeleton` blocks, in the frames the content will have (`u-panel`). Each block pulses itself; `animate-pulse` on a parent switches off the blur inside it.
- `Alert` and `RecordAlert` show the icon of their tone (`noticeToneIcon`). Pass `icon` only when another says more, `false` for a message that lays itself out.
- A disabled field takes `u-field-disabled`, which dims its content. `opacity-50` on the field would fade its blur too.
- Corners in admin: boxes `rounded-lg`, controls `rounded-md`, tags `rounded-sm`.
- Red or amber means on or primary. Admin hover is neutral; the public site hovers in brand through `--button-outline-hover-*`.
- Blur puts an element on its own layer: an icon placed before a field needs `z-1`, and a `position: fixed` child is trapped inside.

## Rich content canvas: who makes the gap
`blockLayout.ts` decides it per block: `rc-flush` only for a full-width band (its own `py-*` is the gap), plus `rc-ground` when it has a tint or photo (64px from ordinary content). A bordered panel is neither, so a block component never sets its own `my-*`. `blockLayout.test.ts` covers the cases.

## app.css split into partials — find content by area, not by grepping app.css
`resources/css/app.css` is now a thin entry that only `@import`s partials (still a single Tailwind build — no bundle-size split between admin/public, see below). Content lives in:
- `theme/base-tokens.css` — @custom-variant, radius @theme, brand @theme inline, brand/status/category/chart tokens
- `theme/design-tokens.css` — consolidated @theme inline (fonts, vusa-*/status-* colors, ui/chart mapping, animations)
- `theme/surface-palette.css` — the canvas/ink palette and typeface on `:root`/`.dark`, shared by every page
- `theme/season-tokens.css` — winter-season colour tokens and `@theme inline` season aliases
- `base/reset.css` — Tailwind v3 border-color compat, base h1-h4, .icon-inline, base layer
- `base/view-transitions.css` — View Transitions API rules
- `admin/surface.css` — admin-only rules (table numerals, progress bar, form field height, radius scale, label variables, `u-caps`)
- `public/surface.css` — reader preferences, toasts and reduced motion (all pages)
- `public/typography.css` — .typography, .rc-prose(-editing), .rc-lead, .rc-h-*, .rc-tag-*
- `public/canvas.css` — .band-masthead, .rc-canvas grid, .rc-shell/.rc-aside, .rc-viewport
- `components/misc.css` — small standalone overrides
- `components/turtle-loader.css` — page-transition turtle loader and NProgress bar colour
- `components/seasonal.css` — seasonal decoration visibility and entrance transitions

Plain CSS outside `app.css` is loaded by its own importer: `admin/tour.css` via `admin.ts`, and `vendor/vue-flow.css` via `StructureGraph/StructureGraph.vue`. Don't move Tailwind `@theme` tokens into them, since only `app.css`'s import graph is a Tailwind entry point; a token declared outside it never compiles into a utility (e.g. `--font-mono`, though only admin may use it).
Vue Flow's own stylesheet arrives with that component in `@layer xyflow`; the `@layer` line at the top of `app.css` places it under the utilities, so keep it first.

## Admin colour system: shape carries the meaning
Token values live in `theme/base-tokens.css`, and Tailwind utility aliases live in `theme/design-tokens.css`. Shape tells the three kinds apart:
- Solid fill is brand (`--brand`/`--brand-fill`): one primary action per region, plus the current-location marker.
- A tinted badge with icon and word is a status (`--status-{neutral|info|progress|attention|success|danger}` + `-surface`/`-border`), rendered through `StatusBadge`.
- A small mark is a category (`--cat-1…8`, toned by `familyColor`/`familySurface`): entity types, event types, units. Never used for status, except a record's own icon tinted by `StatusMark` in a detail card, where it replaces a badge.
- A chart mark is `--plot-*` with its `-ink`: `good`/`mid`/`bad` judge, `a…e` only tell series apart.
- No palette hues (`zinc-500`, `red-600`): `admin-redesign/no-raw-hue` blocks them. White and black stay for contrast over a photo. d3 charts take `var(--…)` from `Graphs/ganttColors.ts`, so they follow the theme without a redraw.
Picking a status role: healthy default → no badge, unless a column or fact exists to state that status; draft, cancelled or archived → neutral; submitted or upcoming → info; in progress → progress; needs action or missing info → attention; done or approved → success; overdue, rejected or failed → danger. Never colour alone. No large coloured surfaces except the neutral ink band.
Gates: `designTokens.test.ts` guards the token list (both themes, cat hues ≥25° apart, every declared token has a use); `Patterns/DesignTokens.stories.ts` (a11y `error`) guards 4.5:1 contrast via `npm run test:storybook`.

## Type: one typeface, one label weight, `text-2xs` as the floor
- Atkinson everywhere. `font-mono` is admin only and only for machine text (shortcut, slug, URL, permission name, password, typed confirmation); a count takes `tabular-nums`.
- `--label-weight` is the weight of buttons, tags, field names and uppercase labels. An uppercase label is `u-caps`, which adds `--caps-tracking`. Nothing smaller than `text-2xs`, and no size typed by hand.
- Never plain `rounded`: it is a fixed 4px that ignores the surface's corners.

## Width checks in JS only for what CSS cannot do
Use `useIsMobile()`, `useAtLeast()` or `useBelow()` when a different component mounts, data loads, or ARIA or portal content changes. The `viewport/shared-width-query` lint blocks raw width queries. Close a sheet when its breakpoint unmounts it, and keep typed action-window input in `useScreenState()`.

## Breakpoints for pages, container queries for reusable components
Page layout, navigation, the shell, dialogs and sheets follow the window. A component that also renders in asides, sheets or panes follows its own width throughout, without mixing `sm:` and `@xl:`.
- `@md` is 28rem, `md` is 48rem. Pick a threshold from the content, about 14rem per column.
- Name the container (`@container/split`) and put it on a parent: an element cannot query itself, and a container collapses inside a shrink-to-fit parent.
- For plain field grids prefer `grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))]`, which needs no container.

## Rich content blocks query `/rc-block`, bands use `--rc-bleed`
Blocks use `@…/rc-block` variants, never window breakpoints: they also render in news articles, beside a ToC and in editor panes. `RCSection` declares the container; a block without it declares its own on the section root.
A threshold above the block's own cap never matches (`inner="wide"` leaves 70rem). Editor and preview hosts carry `.rc-host`, so full-width bands stop at the pane.

## Never end a `:has()` rule in `*`
`tr:has(…) > td > *` makes the browser restyle the whole page on every inserted element, on both sites: one such utility cost 50 ms per insertion and made the Gantt scroll at half speed. Style the element itself or a named child (`[data-slot=…]`). `hasSelectors.test.ts` checks our classes and utilities.
