# Component conventions

How shared Vue components are organised, and which one to reach for. Read this
**before creating a new component** — most of what you need already exists.

Related: [Tables](Tables/CLAUDE.md) · [Breadcrumbs](../Composables/useBreadcrumbsUnified.ts) · [Frontend testing](../CLAUDE.md) · [Storybook](../../../.storybook/CLAUDE.md)

## Tiers

Dependencies run one way — upward only. `npm run lint:boundaries` enforces it and blocks CI; the
zones live in `eslint.config.mjs`.

```
Utils/ Types/ Constants/ Composables/ Search/    no components (Search/ is the non-UI search core)
  ↑
ui/                  shadcn-vue wrappers over reka-ui, styled only through tokens
  ↑
Brand/  Shared/      both surfaces: identity (DisplayHeading, TagChip, DatePlate) and
  ↑                  domain-free controls (LocaleFlag, DarkModeButton, AccessibilitySettings …)
Patterns/            admin building blocks: SectionCard, EmptyState, StatusBadge, SheetForm …
  ↑
<Entity>/ Collection/ AdminForms/ Pickers/ Search/ FileManager/ ActivityLog/ …
  ↑                  domain knowledge; one barrel index.ts per folder
Layouts/             page shells (OverviewPage, CollectionPage, RecordPage, FormPage) and Shell/
  ↑
Features/Admin/<X>/  a screen-sized chunk of one admin area; only pages and other features import it (except Features/Admin/Seasons/index.ts)
  ↑
Pages/Admin/         compose only: no raw <Card>, no hand-rolled hero or grid markup
```

**Placement tests.**
- Does the component call `route()` or reference an `App.Entities.*` type? Then it is not generic:
  it goes in an entity folder, not in `Patterns/`. Pass URLs in as a resolved `href`.
- Will anything outside `Pages/` or `Features/` need it? Then it goes in `Components/`, not
  `Features/` (the sole exception is `Features/Admin/Seasons/index.ts`, which `Components/` may
  import so seasonal code stays self-contained). A feature that grows a second consumer moves down.
- Does it render? Composables, `Search/` and `Utils/` hold logic only. A composable written for one
  component lives next to it (`AdminForms/useDuplicateUserCheck.ts`).
- `Types/` and `Constants/` may `import type` from a component; the rule cannot exempt type imports,
  so those few are not zoned.

## Two surfaces

The public site has its own primitives tier and visual language (sharp corners, hairline rules,
one brand accent per view):

```
ui/  →  Brand/ + Shared/  →  Public/Base/  →  Public/<area>/  →  Public/Layouts/  →  Pages/Public/
ui/  →  Brand/ + Shared/  →  Patterns/     →  <Entity>/       →  Layouts/         →  Pages/Admin/
```

The two never import each other; what both need lives in `Brand/`, `Shared/` or `ui/`. Two
exceptions are deliberate: `RichContent/` renders public blocks inside the admin editor, and the
navigation builder previews the public site. Where both surfaces have a
component for the same idea, that is deliberate too: `Patterns/DateBadge` is a muted inline badge,
`Brand/DatePlate` a square plate with a brand rule sized to sit on a photograph.

### `Components/Public/Base/`

| I need… | Use |
|---|---|
| A page section (measure + vertical rhythm) | `SectionBand` |
| A ruled headline block (eyebrow + title + lead) | `DisplayHeading` |
| The band a listing/detail page opens with | `PageTitleBand` |
| A brand-coloured kicker on its own | `EyebrowLabel` |
| A section's heading inside a page | `SectionHeading` |
| Tabs that lead to sibling pages | `LinkTabs` |
| A list of things (instead of cards) | `HairlineList` + `HairlineRow` |
| A public event's or meeting's day/month plate | `Brand/DatePlate` |
| A fixed-ratio image | `MediaFrame` |
| One event in a public list | `Public/Calendar/EventRow` in a `HairlineList` |
| One meeting in a public list | `Public/Meetings/MeetingRow` in a `HairlineList` |
| A category marker | `TagChip` |
| Reader preferences (text size, contrast, underlines) | `AccessibilityMenu` (its panel is `Shared/AccessibilitySettings`) |
| The site mark | `HeaderWordmark` |
| A primary call to action | `ui/button` with `variant="brand" size="lg"` |

Rules for anything added there:

- **Colour comes from tokens** — `bg-card`, `text-muted-foreground`, `border-border`,
  `text-brand`. A hardcoded `bg-white dark:bg-zinc-900` cannot follow the surface, which is the
  whole point of the tier.
- **`--brand`, not `--accent`.** `--accent` is shadcn's hover/muted surface (`focus:bg-accent` on
  dropdown items). The VU SA brand — red on light, amber on
  dark — is `text-brand` / `bg-brand-fill` / `text-brand-foreground`.
- **No `rounded-*`.** The public surface zeroes the radius scale, but `rounded-full` is a literal
  and would survive it.
- **Domain-free**, same as `Patterns/`: no `route()`, no `App.Entities.*`. Pass a resolved `href`.
- **Every primitive ships a story** covering its variants; accessibility violations fail it. Storybook is the only place the rendered result can be checked in both themes —
  jsdom cannot resolve Tailwind's `dark:` variant.

## Buttons and controls (both surfaces)

- `ui/button` is the one button. Variants are token-only (`brand`, `outline`, `default` ink,
  `ghost`, `secondary`, `destructive`, `link`); `brand` defaults to bold uppercase, `link` to plain,
  and other variants to sentence case. An explicit `voice` wins on every variant. Public buttons that retain
  uppercase use `voice="brand"`; in admin, uppercase is only for primary actions
  (`.ai/rules/js-pages-admin.md`). `voice="sentence"` is the admin's sentence-case button for
  outline, ghost, row actions and chips. `voice="plain"` is for calendar cells and pagination numbers.
  `size` alone sets the height, whatever the variant or voice: `default` 40px like every field and control,
  `sm` 36px in toolbars and row actions, `xs` 32px, `lg` 48px for a page's primary, `icon-lg` a 40px square
  beside a field. All but `icon-xs` grow to 44px on touch by themselves — don't pass a height class.
- `ui/control` holds the bordered control both sites build filters and toolbar triggers from:
  `controlVariants({ size, active, voice })` (`voice="brand"` uppercase default for public/standard controls; `voice="sentence"` for admin quick filters, facet pills, and toolbar buttons),
  `segmentGroupClass` + `segmentVariants({ active })` for view toggles, `searchFieldClass`,
  `controlCountClass`. Don't hand-roll `border-brand bg-brand/5 …` again.
- A list's own controls are shared too, with icons passed as slots: `Shared/SearchField`, `Shared/FilterToggle` (Filtrai with a count), `Shared/ActiveFilterChips`, `Shared/LoadMoreButton`, `ui/control/SegmentedToggle`.
- Backgrounds come from the named surfaces (`bg-field`, `u-control`, `u-panel`, `u-inset`), see `.ai/rules/css.md` and the `Surfaces` story.
- `ui/input` and `ui/textarea` are token-driven text controls: `inputVariants({ variant, size })` and `textareaVariants({ variant })`. Default size is `h-11` (44px touch) matching buttons and controls; use `size="sm"` (`h-9`) for compact toolbars. Both fill with `bg-field` wherever they stand; never pass a fill.
- `ui/select` uses `selectTriggerVariants({ variant, size })` and `ui/single-select` uses its own `singleSelectTriggerVariants({ variant, size })`: `h-11` default height, the same `bg-field`; `ui/select` corners are square on public and softly rounded on admin.
- `ui/card` provides `cardVariants({ variant })` (`default`, `surface`, `interactive`, `ghost`). Hairline border, square corners on public and softly rounded on admin, no shadows.
- `ui/badge` defaults to sentence case / literal casing (`voice="sentence"`), with opt-in `voice="brand"` for uppercase.
- `Brand/TagChip` provides square tag kickers with `tagChipVariants({ variant })` (`solid`, `outline`, `muted`).
- `StatusBadge` renders sentence case by default, automatically keeping `contentStatuses`, `bannerStatuses`, `goalStatuses` and `operatingStatuses` uppercase (or via explicit `voice="brand"`).
- Tables style through `ui/table` (hairline box, shaded uppercase header, roomy rows).

## What do I reach for?

| I need… | Use | From |
|---|---|---|
| A workspace **overview** | `OverviewPage` | `@/Components/Layouts/OverviewPage.vue` |
| Tabs that split an overview, in one sticky bar with their shared filters | `PageTabs` | `@/Components/Patterns/PageTabs.vue` |
| An explanation for a chart or number (ⓘ) | `InfoHint` | `@/Components/Patterns` |
| How much a figure changed (↑7) | `ChangeMark` | `@/Components/Patterns` |
| An admin **collection** (rows / table / preview) | `CollectionPage` + a Typesense, database or local source | `@/Components/Layouts/CollectionPage.vue`, `@/Composables/useCollectionSource` ([Tables/CLAUDE.md](Tables/CLAUDE.md)) |
| An admin **record** page | `RecordPage` | `@/Components/Layouts/RecordPage.vue` |
| Who just changed the open record (`useLiveChanges`) | `LiveUpdateMark`; rows take `LIVE_WASH_CLASS` from Patterns | `@/Components/Layouts/LiveUpdateMark.vue` |
| A message on a record | `RecordAlert` | `@/Components/Patterns` |
| A record status its viewer may change | `RecordStatusMenu` | `@/Components/Patterns` |
| A **create/edit** form page | `FormPage` | `@/Components/Layouts/FormPage.vue` |
| A titled group of fields inside a form | `FormSection` | `@/Components/Patterns` |
| A settings box in a form's `#aside` (+ switch rows) | `FormPanel`, `FormToggleRow` | `@/Components/Patterns` |
| A small create/edit over its collection or record | `SheetForm` | `@/Components/Patterns` |
| "Are you sure?" before ending, discarding or deleting | `ConfirmDialog` | `@/Components/Patterns` |
| A status (reservation, vote, task, content…) | `StatusBadge` + the enum's icon-bound map in `Constants/statusIcons.ts` | `@/Components/Patterns` |
| An entity type's icon + category colour | `EntityTypeMark` / `getEntityTypeDefinition` | `@/Components/Patterns/EntityTypeMark.vue`, `@/Constants/entityTypes` |
| A settings screen with several independent saves | `OverviewPage` + a `SectionCard` per block | `@/Components/Layouts/OverviewPage.vue`, `@/Components/Patterns` |
| What the chosen settings mean, inside a form panel | `FormCallout` | `@/Components/Patterns` |
| A text field with an icon inside (link, Facebook) | `InputWithIcon` | `@/Components/ui/input` |
| A day, a moment, a time or a period | `DatePicker`, `DateTimePicker`, `DateRangePicker`; `TimePicker` | `@/Components/ui/date-picker`, `@/Components/ui/time-picker` |
| A titled panel (list, fields, anything) | `SectionCard` | `@/Components/Patterns` |
| A linked row for one entity (icon, label, chevron) | `EntityLinkCard` | `@/Components/Patterns` |
| A ruled grid of destinations (icon, label, description) — Visi skyriai, overview sections, quick access | `NavigationTiles` (`WorkspaceSectionTiles` for a workspace's catalog sections) | `@/Components/Patterns`, `@/Components/Overview/WorkspaceSectionTiles.vue` |
| A short list whose order the user changes (drag handle + arrows) | `SortableRowList` | `@/Components/Collection/SortableRowList.vue` |
| A month/day date tile | `DateBadge` | `@/Components/Patterns` |
| "Nothing here yet" / Filter empty | `EmptyState` | `@/Components/Patterns` |
| Loading placeholder shaped like content | `CollectionSkeleton`, `RecordSkeleton`, `FormSkeleton`, `SectionCardSkeleton` | `@/Components/Patterns` |
| Hairline top loading bar for panels/tables | `TopProgressBar` | `@/Components/Patterns` |
| A list of rows in a record section | `CollectionRowList frame="panel"` with `CollectionRow` | `@/Components/Collection/CollectionRowList.vue` |
| An empty file section that accepts drops | `FileDropEmptyState` | `@/Components/Files` |
| Documents for any model | `FileablePreviewCard` | `@/Components/Files` |
| A clickable card's hover styling | `interactiveCardClass` | `@/Utils/interactiveCard` |

Do **not** hand-roll `<Card><CardHeader><CardTitle>` in a page. That is
`SectionCard`, which already handles the title, icon, count badge, action
link/button, empty state and footer.

## Before adding a new card component

There are already ~40 card components. Check for an existing one first:

```bash
find resources/js -name '*Card*.vue' -not -path '*/ui/*'
```

Then, in order of preference:

1. Can `SectionCard` or `EntityLinkCard` do it with different props? Use it.
2. Is it the same entity as an existing card? Extend that card with a prop or slot.
3. Genuinely new *and* domain-free? Add to `Patterns/` and export from its barrel.
4. Genuinely new and entity-specific? Add to the entity folder and its barrel.

Page-local components (`Pages/Admin/<Domain>/Components/`) are a last resort, for
things that truly cannot be reused. `Dashboard/` is the only folder doing this today.

## Writing a shared component

`Patterns/EntityLinkCard.vue` is the reference implementation. Match its shape:

- Props **and** a matching slot for anything a caller might need to override
  (`:title` prop with a `#title` slot that wins).
- Merge incoming classes with `cn()` from `@/Utils/Shadcn/utils` and accept
  `class?: HTMLAttributes['class']`.
- Add a `data-slot="kebab-name"` on the root for styling and test hooks.
- Type-based `defineProps` / `defineEmits` (enforced by ESLint).
- Every colour needs its `dark:` counterpart, or use semantic tokens
  (`bg-card`, `text-muted-foreground`, `border-border`) which already adapt.
- Comment *why* a non-obvious class or branch exists, not what it does.

State belongs in the page; components communicate upward via typed emits or
`defineModel`. `Components/ui/control/SegmentedToggle.vue` is a good
example of a component that is a control rather than a container.

## FormPage, SheetForm, FormSection

`FormPage` is the shell for a form that edits one record's own attributes (`.ai/rules/admin-forms.md`), on the
tinted edit canvas with a "Redaguoji" / "Kuri naują" eyebrow, a `u-display` title and lead. While it is mounted
the shell is in **focus mode** (`useShellFocus`): the workspace picker, palette, section tabs, breadcrumbs and
bottom nav give way to the form's own bar (back, save state, `#header-actions`, Išsaugoti), teleported into
`ShellTopBar`; below `md` Išsaugoti sits in a bottom save bar instead. Pass an `#aside` slot for the two-column
layout (the v0 shape) to keep fields in the main column and group settings in `FormPanel`s (`Patterns/`, with `FormToggleRow` for switch
rows) — `PageForm.vue` and `NewsForm.vue` are the reference. The layout supplies the editor chrome from props:
`public-url` (Peržiūrėti viešai), `activity-subject` (change history), `created-at` / `updated-at` (facts at the
end of the aside); in the two-column shape `#danger-zone` closes the aside. Content editors share
`AdminForms/ContentPublishPanel` (status, publish time, visibility callout), `ContentLanguagePanel` (language +
other-language link) and `TenantSelectField`; choices of 2–5 options use `Patterns/FormSegmentedControl`, and
a picker's trigger is `Button variant="field"`. Without an aside the form stays one
column (`#advanced` "Papildomi nustatymai", `#danger-zone`). It owns two behaviours callers should not re-implement: **⌘/Ctrl + Enter**
submits, and on a failed submit the error summary is scrolled into view and focused, each message focusing its
field. Esc only blurs the focused field — a page is not a dialog, so Esc never navigates away. Pass
`mode="create"` for a new record (the bar never claims "all saved"), `field-ids` when an error key is not the
field's id (`name.lt` → `duty-name`), and `:available-locales="['lt', 'en']"` + `v-model:locale` only for a form that switches
fields by language (the switch is hidden by default). Field labels
and hints come from `FormFieldWrapper` (sentence-case `text-sm` label, hint under the field — never a tooltip).
Relations with their own lifecycle do **not** belong in it.

`SheetForm` is the same idea over a collection or record, with the same `v-model:locale` opt-in when two or more fields translate (one translatable field takes `FormLocaleSwitch compact` in its `#label-end` instead): a right sheet, a bottom sheet below `md`, a
`#danger-zone` in the body (never the footer), and a `dirty` prop that makes Esc, the overlay and
Atšaukti ask before discarding. `FormSection` titles only a part that works on its own (a list of courses, a password change);
what a reader should know about a field goes in its `hint`. `ConfirmDialog` is the one confirmation: name the result on the button
("Užbaigti pareigas", "Ištrinti"), never a native `confirm()`.

## RecordPage

`RecordPage` is the canonical shell for migrated records. It owns the identity, status line and
action bar, key facts, desktop tabs/mobile section switcher, collection-context navigation, and the
final `activity` slot. `RecordAlert`, `RecordStatusMenu` and `RecordFactStrip` are its parts; every
record page has a story in its subject's group (`Pages/Admin/recordPageStory.ts`). Pass resolved URLs and
permission-filtered actions;
domain behavior stays in the page.

Collections: see [Tables/CLAUDE.md](Tables/CLAUDE.md).
