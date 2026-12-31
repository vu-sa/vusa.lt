---
paths:
  - 'resources/css/**/*.css'
  - 'resources/js/**/*.vue'
---

# Css

## Public surface: --brand vs --accent, --ink, radius trap
- `--accent` is shadcn's hover/muted surface (`focus:bg-accent` on dropdown items) — never repurpose it as the brand colour. Ghost buttons hover with a translucent ink tint (`bg-foreground/[0.07]` + `backdrop-blur-sm`), not `--accent`: an opaque paper fill shows as a block over the winter sky or any tinted band. Brand red (light) / amber (dark) lives in `--brand` / `--brand-fill` / `--brand-foreground` (`text-brand`, `bg-brand-fill`).
- `--brand` turns amber in the dark theme. For amber in both themes (dots, marks, never text on paper) use `bg-brand-amber`; for red in both, `bg-brand-fixed`.
- `--ink` (`:root`) is the fixed-dark ground for surfaces that lay white type over a photo — hero, mega-menu featured card, calendar scrims. Deliberately NOT theme-swapped (stays dark in light mode too, since the scrim is what keeps the copy legible). Use `bg-ink` / `from-ink` / `via-ink`, never raw `black` / `zinc-900`, for that treatment.
- `rounded-full` survives the public site's zeroed radius scale; override it with `rounded-none` (`Avatar` is the usual offender). Token placement: `.ai/rules/css-files.md`.

## Surfaces: one palette, `data-surface` only for real differences
`data-surface="public|admin"` on `<html>` does not scope the palette — palette, toasts, a11y and reduced motion are global. Scope a rule to it only when the surfaces genuinely differ: public prose colour (`public/typography.css`, kept off the admin Tiptap editor, so rich-content previews stamp `data-surface="public"`), Vue Flow borders, admin table numerals, the progress bar, and the admin radius scale and label variables (`--label-weight`, `--caps-tracking`) — each reset under a nested `[data-surface="public"]` preview. Don't stamp it on popovers or wrappers to "get the public palette" — they already have it.

## Named surfaces: pick by what the element is
Utilities in `theme/surface-palette.css`, values per site in `admin/surface.css`; blur and the solid high-contrast version are built in. Never a one-off fill such as `bg-card/60` or `bg-secondary/40`. All of them side by side: the `Surfaces` story.
- `bg-field`: typed or picked in. `u-control`: pressed (outline button, filter, sort, chip, row action); `u-control-ground` for a toggle's frame. `u-panel`: a box on the page (`PANEL_CLASS` clips it, `u-panel-ground` is its glass alone). `u-inset`: a quiet area inside a box or overlay. `u-tag`: a tag that names a unit, count or property (`Badge secondary`); a tag that judges keeps its status tint. `u-link`: an inline text link — soft `currentColor` underline at rest (4px offset for Lithuanian ogoneks), solid on hover/focus and in high contrast. Messages: `Alert` variants or `RecordAlert`, both on `noticeToneClass`. Menus, sheets and the selection bar stay solid `bg-popover`.
- Menus, selects, comboboxes, popovers and hover cards take panel, row, label and motion from `ui/menu`; a caller sets width, height and indent (`pl-*`). Hover is neutral, brand marks the current row (`aria-current`), a dangerous row is `variant="destructive"`. `admin-redesign/no-menu-restyle` blocks the rest.
- Loading: `ui/skeleton` blocks, in the frames the content will have (`u-panel`). Each block pulses itself; `animate-pulse` on a parent switches off the blur inside it.
- `Alert` and `RecordAlert` show the icon of their tone (`noticeToneIcon`). Pass `icon` only when another says more, `false` for a message that lays itself out.
- A disabled field takes `u-field-disabled`, which dims its content. `opacity-50` on the field would fade its blur too.
- Corners in admin: boxes `rounded-lg`, controls `rounded-md`, tags `rounded-sm`.
- Red or amber means on or primary. Admin hover is neutral; the public site hovers in brand through `--button-outline-hover-*`.
- Blur puts an element on its own layer: an icon placed before a field needs `z-1`, and a `position: fixed` child is trapped inside.

## Admin colour system: shape carries the meaning
Token values live in `theme/base-tokens.css`, and Tailwind utility aliases live in `theme/design-tokens.css`. Shape tells the three kinds apart:
- Solid fill is brand (`--brand`/`--brand-fill`): one primary action per region, plus the current-location marker.
- A tinted badge with icon and word is a status (`--status-{neutral|info|progress|attention|success|danger}` + `-surface`/`-border`), rendered through `StatusBadge`.
- A small mark is a category (`--cat-1…8`, toned by `familyColor`/`familySurface`): entity types, event types, units. Never used for status, except a record's own icon tinted by `StatusMark` in a detail card, where it replaces a badge.
- A chart mark is `--plot-*` with its `-ink`: `good`/`mid`/`bad` judge, `a…e` only tell series apart.
- No palette hues (`zinc-500`, `red-600`): `admin-redesign/no-raw-hue` blocks them. White and black stay for contrast over a photo. d3 charts take `var(--…)` from `Graphs/ganttColors.ts`, so they follow the theme without a redraw.
Picking a status role: healthy default → no badge, unless a column or fact exists to state that status; draft, cancelled or archived → neutral; submitted or upcoming → info; in progress → progress; needs action or missing info → attention; done or approved → success; overdue, rejected or failed → danger. Never colour alone. No large coloured surfaces except the neutral ink band.
Gates: `designTokens.test.ts` guards the token list (both themes, cat hues ≥25° apart, every declared token has a use); `Patterns/DesignTokens.stories.ts` (a11y `error`) guards 4.5:1 contrast via `npx vp run test:storybook`.

## Type: one typeface, one label weight, `text-2xs` as the floor
- Atkinson everywhere. `font-mono` is admin only and only for machine text (shortcut, slug, URL, permission name, password, typed confirmation); a count takes `tabular-nums`.
- `--label-weight` is the weight of buttons, tags, field names and uppercase labels. An uppercase label is `u-caps`, which adds `--caps-tracking`. Nothing smaller than `text-2xs` (linted). Body and control text uses the scale; a display title may set its own size, as `RecordPage` does.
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
