---
paths:
  - 'resources/js/Pages/Admin/**'
  - 'resources/js/Features/Admin/**'
---

# Js Pages Admin

## Every admin page is one of seven page types
Pick the shell by what the page is for, then build it on that shell:
- Overview (starts a day or workspace): `Layouts/OverviewPage`.
- Collection (many of one thing): `Layouts/CollectionPage` + `useDatabaseCollectionSource` / `useTypesenseCollectionSource`.
- Record (one thing with relations, status or discussion): `Layouts/RecordPage`.
- Form (the content itself, e.g. news or pages; the editor is canonical): `Layouts/FormPage` + `FormSection`.
- Sheet form (≤ ~4 fields, no relations): `Patterns/SheetForm` over its collection.
- Guided flow (occasional task, ≤ ~6 decisions): an ActionWindow flow.
- Workbench (canvas: rich editor, Gantt, graph, navigation builder): full-bleed, may have a local side panel.
One canonical page per record: work objects (meeting, institution, duty, user, problem, reservation, form, support request) → record page; content (news, pages, calendar, banners) → its editor. Lists link only there.
Dialog vs sheet vs page: confirming → dialog; small create/edit or preview → sheet (bottom sheet below `md`); shareable or longer than one screen → page.

## Collection and record anatomy
The v0 `/sistema/puslapiai` prototype is the reference for a shared collection layout with the same search and filter controls across result views.
Collection (`CollectionPage`; see `IndexPages.vue` for the admin reference and `ShowDocuments.vue` for the public filter band): title band (brand eyebrow, `u-display` title, lead, one `lg` create) → quick-filter chips → a hairline filter band: search · Filtrai (count badge) · Rikiuoti · Ištrinti (N) · view toggle (Eilutės · Lentelė · Peržiūra; rows only below `md`, preview from `xl`) → active chips + "Išvalyti visus" · "Rasta N" → results → "Rodyti daugiau" (50 at a time, restored on back). The URL carries filters, sort, view and `?item=`. Tenant scope is a visible filter. The preview pane is the default only for queues. Selection is TanStack's (`selectable` + `#bulk-actions`, bottom-pinned bar); the most common workflow change is an optimistic row action. Trash is a filter over the same page and source contract — never a separate trash page or table — and soft delete gets an undo toast.
Record (`RecordPage`; copy `Pages/Admin/Reservations/ShowResource.vue`, see `ShowMeeting.vue` for tab deep links and lazy-loaded panels): identity band (type eyebrow, identity anchor — photo, logo, date plate or entity mark — title, status, ONE primary action, ⋯ for edit/merge/delete/copy link) → key-facts deck (`Patterns/RecordFactStrip`: separated, softly rounded `rounded-lg`, intrinsic-height `backdrop-blur-sm` mini-cards partitioned into status/signal cards on the left via `group: 'status'` or `status` and quieter neutral context cards on the right, truncating long institution/record links with ellipsis) → tight inline `#alert` and `#next-actions` directly under the facts → sections (tabs when ≥2) → Komentarai (`RecordActivity`; change history lives in ⋯) last. Relations are managed here. Opened from a filtered list → ‹ 3 / 24 ›. Merge is a ⋯ / bulk action, never a page.
Record next actions — three action tiers: 1 CTA (brand fill, one per region: the header primary); 2 Needed (workflow steps, what completes the record: solid outline, ink); 3 Fill in (optional detail that enriches the record: dashed `border-muted-foreground/50`, muted, `+` or the related model's icon via `getEntityTypeDefinition`). On records, tiers 2–3 go in `RecordPage`'s `#next-actions` slot as `RecordNextActions`, below the facts and `#alert` and above the content: needed actions first, a vertical hairline, then fill-ins. An empty `OverviewSection` with `emptyAction` becomes a fill-in when the page provides an `OVERVIEW_STATUS_KEY` registry (`ShowAgendaItem.vue` is the reference). Tier 1 stays in the header, and read-only viewers get no strip. The strip never alerts: missing required data is a status for the facts or `#alert`, and `#alert` holds messages, not action rows. Keep it to about five buttons.

## Surface changes returning users would miss
Wrap the entry point of a new or relocated feature with `@/Components/Patterns/SpotlightPopover.vue` when a returning user would miss it unaided. Visible section tabs already show the entry point.
Use `useFeatureSpotlight('<feature>-v<n>')` from `@/Composables/useFeatureSpotlight` to persist dismissal per user through the tutorial-progress API. Dismiss when the user engages the feature, including opening its menu. Bump the version when the feature changes enough to surface again. See `Features/Admin/Responsibilities/DutyResponsibilitiesSection.vue`.

## Row actions in a rows view
One action set on rows, tables and the detail card: **Atidaryti** (`role: 'open'`, `primary: true`) + ⋯, with Redaguoti in ⋯ (`menuOnly: true`). A workflow step takes the labelled slot instead when one is due. Detail cards use `layout="preview"` for a single labelled action and overflow. Labelled actions use the same neutral outline styling in every collection view. Narrow rows are content plus a bordered ⋯: the title opens the record and the primary action leads the menu, never a boxed button under the content, which reads as a separate object. A row at least 672px wide shows the labelled action beside ⋯; `Collection/CollectionRow` measures its own width because the same row runs full-width, beside a preview and inside a record section, and a menu in a portal cannot follow a container query.

## Record sections share one row and header vocabulary
- A section header's action is `Patterns/SectionHeaderAction` (text-sized, brand; `tone="muted"` beside another), never a `ui/button`: a button makes the header taller than its siblings.
- A list inside a record section is `Collection/CollectionRowList` + `CollectionRow` (`ROW_PADDING_CLASS`), never a hand-rolled `ul`: `frame="attached"` right under an `OverviewSection` header, whose rule is the box's top; `frame="box"` under a subheading. Plain top-and-bottom rules belong to collection views. The header gap and the attached box's pull share `Patterns/sectionSpacing.ts`.
- A record with tabs passes `sectionQueryKey` (usually `tab`) to `RecordPage`, so each tab is a history entry and a deep link.
- A tab that would only be empty is not shown. Whoever can fill it gets a fill-in in `#next-actions` (`RecordNextActions :fill`) that opens the add sheet; the tab returns, and opens, once the reload brings content. Render the slot only when there are actions, so a reader gets no empty strip (ShowInstitution's Ryšiai and Failai are the reference).
- A meeting's result, wherever it is summarised (row, card, preview), is `Meetings/MeetingOutcome` over the `Meeting::outcomeSummary()` fields, never hand-rolled agenda counts or check marks.
- A popover's own action is `ui/popover/PopoverFooterAction`: a full-width foot, uppercase like the date-time picker's „Dabar / Gerai“ (`tone="muted"` for the secondary). It is the one uppercase non-primary button, because it ends the popover rather than sitting among content.

## Index views say each fact once
- Nothing repeats within a view: a tag never sits beside the counts it sums up, a column never repeats another, and a detail card never restates what its own section lists.
- The left item beside a detail card is the row with less: no buttons and no tags (`view === 'preview'`). The card carries them.
- Row sub-lines join their parts with a middle dot. Quick filters read `Label · N` through `quickFilterLabel`, and the plain label at zero.
- Status is edited in the detail card or the form, never in a row or table cell. The exception is a list whose main job is that decision: documents are published from their row.
- A record that stopped working gets `rowMuted` and a mark before its name, shows no activity status, and stays reachable through a Būsena filter rather than a column.
- Table columns: the title column takes the width left over (`tableMinWidth` is the sum of the fixed columns plus a readable title). Every collection has Sukurta and Atnaujinta with `defaultHidden`; a `sortField` needs both directions in the source's sort options, and then its header sorts.

## Admin visual budget, distinctness and responsiveness
- Budgets: uppercase is for the few things that anchor a screen — the primary creation button (a region's one brand-filled action, a page's `lg` primary, dialog primary confirms), section titles, form field labels, eyebrows, workspace tabs, page headlines (`u-display`), content publishing options (`contentStatuses` / `bannerStatuses`), and one operating status per model (`operatingStatuses`). Every other button — outline, ghost, secondary, row actions, filter or preset chips, and admin toolbar controls (Filtrai, Rikiuoti, Išvalyti visus) — and every other tag, chip, resource label (literal name), or status badge is sentence case: pass `voice="sentence"` to `ui/button` and `controlVariants` rather than restyling per page. One brand-filled action per region. Minimum 12px text (11px eyebrows and table header labels).
- Structure comes from hairlines and whitespace. No shadows, gradients, `rounded-*` or cards in cards; a bordered box means "an object you act on". Titled panels are `SectionCard`, not raw `ui/card`. Empty sections collapse to one line.
- Distinctness comes from identity (a record's anchor or entity mark), a stated location (a collection's eyebrow names the workspace only, "VISAK", because its headline already names the section; tab title "X · Posėdis · VU SA") and the page-type silhouette, never from per-workspace colours. Editing sits on the tinted `secondary` canvas with a "REDAGUOJI" eyebrow, so viewing never looks like editing. At most one ink band per screen, only with meaning.
- Design widths are 390 · 820 · 1180 · 1440, light + dark. Touch targets ≥44px via `pointer-coarse:`. Nothing hover-only. Dialogs become bottom sheets below `md`. Sticky save bar; filters go in a sheet on mobile.

## Legacy admin pages: migrate on touch, then fence
Pages still on `AdminContentPage`, `PageContent` or `FormUpsertLayout` (`UpsertModelLayout`) are legacy (`IndexTablePage` is gone). Don't build new pages on them. When you substantially change one, migrate it:
- classify it (page type) and place it (catalog entry)
- strip cards, shadows, `rounded-*`, raw hues and sub-12px text
- rebuild on the page-type shell with one primary action; move relations to the record and delete into ⋯
- fix copy (tu, glossary)
- add states: teaching empty, content-shaped skeleton, error, no permission
- check 390/820/1180/1440 light + dark, touch and keyboard
- test the changed contracts (gates, redirects, deferred props)
- retire stale tours and docs
The `admin-redesign/no-legacy-utility` error rule applies to all `Pages/Admin/**` by default. After migrating a grandfathered file, remove its path from `LEGACY_ADMIN_EXCEPTIONS` in `eslint.config.mjs`. Code kept only for backward compatibility carries `@deprecated` naming its replacement.

## Scroll regions and navigation scroll
The admin shell uses an inner scroll container (`div[data-slot="admin-scroll-area"]`) with the `scroll-region` attribute. Inertia resets scroll to top (`(0, 0)`) by default on all page visits (`<Link>`, `router.visit`).
- **Default off**: Never add `preserveScroll: true` to navigation links, tabs, breadcrumbs, or catalog items that make a server visit.
- **Record tabs are the exception**: `RecordPage`'s `sectionQueryKey` turns a tab change into a client-side history entry (`router.push`, no request), so Back returns to the previous tab. It preserves scroll because the page does not change; `RecordPage` itself brings the new section's top into view.
- **When `preserveScroll: true` is allowed**:
  1. Inline table mutations (restoring, toggling status, task completion).
  2. Submitting drawer/sheet forms (`SheetForm`) over a base collection or record.
  3. Granular sub-mutations on record pages (e.g. uploading an agenda document, generating a password).
  4. Saving an edit form in place (`Edit*.vue` updates) to maintain the editor's position.

Institution records open Santrauka at every viewport. Phones use a sticky single-section selector. Duties remain a stable section with a bounded overview preview; institution-wide discussion lives in Komentarai. Keep an emptied optional section visible for the current visit.
