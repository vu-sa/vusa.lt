---
paths:
  - 'resources/css/app.css'
  - 'resources/css/**/*.css'
---

# Css

## Public surface: --brand vs --accent, --ink, radius trap
- `--accent` is shadcn's hover/muted surface (`focus:bg-accent` on dropdown items) — never repurpose it as the brand colour. Ghost buttons hover with a translucent ink tint (`bg-foreground/[0.07]` + `backdrop-blur-sm`), not `--accent`: an opaque paper fill shows as a block over the winter sky or any tinted band. Brand red (light) / amber (dark) lives in `--brand` / `--brand-fill` / `--brand-foreground` (`text-brand`, `bg-brand-fill`).
- `--ink` (`:root`) is the fixed-dark ground for surfaces that lay white type over a photo — hero, mega-menu featured card, calendar scrims. Deliberately NOT theme-swapped (stays dark in light mode too, since the scrim is what keeps the copy legible). Use `bg-ink` / `from-ink` / `via-ink`, never raw `black` / `zinc-900`, for that treatment.
- The radius scale (`--radius-*`, `0px` by default; admin sets a small scale in `admin/surface.css`) lives in plain `@theme` in `theme/base-tokens.css`, not `@theme inline`. An `inline` block precomputes the value into a literal at build time, so a scoped override of the same var does nothing. `rounded-full` is a literal too and survives the zeroed scale regardless; override it explicitly with `rounded-none` per component (`Avatar` is the recurring offender).
- A `dark:`-prefixed class beats an unprefixed one regardless of source order, so a colour override needs its `dark:` twin (see public.md).

## Surfaces: one palette, `data-surface` only for real differences
`data-surface="public|admin"` on `<html>` does not scope the palette — palette, toasts, a11y and reduced motion are global. Scope a rule to it only when the surfaces genuinely differ: public prose colour (`public/typography.css`, kept off the admin Tiptap editor, so rich-content previews stamp `data-surface="public"`), Vue Flow borders, admin table numerals, the progress bar, and the admin radius scale and weight variables (`--action-weight`, `--caps-weight`, `--caps-tracking`) — each reset under a nested `[data-surface="public"]` preview. Don't stamp it on popovers or wrappers to "get the public palette" — they already have it.

## app.css split into partials — find content by area, not by grepping app.css
`resources/css/app.css` is now a thin entry that only `@import`s partials (still a single Tailwind build — no bundle-size split between admin/public, see below). Content lives in:
- `theme/base-tokens.css` — @custom-variant, radius @theme, brand @theme inline, brand/status/category/chart tokens, dark-mode-init
- `theme/design-tokens.css` — consolidated @theme inline (fonts, vusa-*/status-* colors, ui/sidebar/chart mapping, animations)
- `theme/surface-palette.css` — the canvas/ink palette and typeface on `:root`/`.dark`, shared by every page
- `public/surface.css` — reader preferences, toasts and reduced motion (all pages), plus the public-only rules
- `admin/surface.css` — admin-only rules (table numerals, progress bar, form-page fields, radius scale, weight variables)
- `public/typography.css` — .typography, .rc-prose(-editing), .rc-lead, .rc-h-*, .rc-tag-*
- `public/canvas.css` — .band-masthead, .rc-canvas grid, .rc-shell/.rc-aside, .rc-viewport
- `base/reset.css` — Tailwind v3 border-color compat, base h1-h4, .icon-inline, base layer
- `base/view-transitions.css` — View Transitions API rules
- `components/misc.css`, `vendor/vue-flow.css` — small standalone/vendor overrides

Admin-only plain CSS (not Tailwind-generated) still lives in `admin.css`/`driver-tour.css`, loaded separately via `admin.ts` — don't move Tailwind `@theme` tokens there, since only `app.css`'s import graph is a Tailwind entry point; a token declared outside it never compiles into a utility (e.g. `--font-admin` must stay in `theme/design-tokens.css` for `.font-admin` to exist at all, even though Inter is admin-only in practice).

## Admin colour system: shape carries the meaning
Tokens live in `resources/css/theme/design-tokens.css`. Shape tells the three kinds apart:
- Solid fill is brand (`--brand`/`--brand-fill`): one primary action per region, plus the current-location marker.
- A tinted badge with icon and word is a status (`--status-{neutral|info|progress|attention|success|danger}` + `-surface`/`-border`), rendered through `StatusBadge`.
- A small mark is a category (`--cat-1…8` + `-surface`): entity types, event types, units, chart series. Never used for status, except a record's own icon tinted by `StatusMark` in a detail card, where it replaces a badge.
Picking a status role: healthy default → no badge, unless a column or fact exists to state that status; draft, cancelled or archived → neutral; submitted or upcoming → info; in progress → progress; needs action or missing info → attention; done or approved → success; overdue, rejected or failed → danger. Never colour alone. No large coloured surfaces except the neutral ink band.
Gates: `designTokens.test.ts` guards the token list (both themes, cat hues ≥25° apart); `Patterns/ColourSystem.stories.ts` (a11y `error`) guards 4.5:1 contrast via `npm run test:storybook`.
