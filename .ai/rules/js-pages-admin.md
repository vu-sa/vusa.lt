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
Every bottom sheet has a `SheetHandle`, and only the handle drags. `SheetContent side="bottom"` and `DrawerContent` add it; a `DialogContent` that docks to the bottom on phones puts one first.

## Collection and record anatomy
The v0 `/sistema/puslapiai` prototype is the reference for a shared collection layout with the same search and filter controls across result views.
Collection (`CollectionPage`; see `IndexPages.vue` for the admin reference and `ShowDocuments.vue` for the public filter band): title band (brand eyebrow, `u-display` title, lead, one create button as tall as the search field) → quick-filter chips → the filter controls, set apart by space, never by rules: search · Filtrai (count badge; `Ištrinti (N)` lives in the expanded filter bar or mobile sheet) · view toggle (Eilutės · Lentelė · Peržiūra, plus opt-in Kortelės; Eilutės and opt-in Kortelės below `md`, preview from `xl`) → active chips + "Išvalyti visus" → results toolbar ("Rasta N" · Rikiuoti · Stulpeliai) → results → "Rodyti daugiau" (50 at a time, restored on back). The URL carries filters, sort, view and `?item=`. Tenant scope is a visible filter. The preview pane is the default only for queues. Selection is TanStack's (`selectable` + `#bulk-actions`, bottom-pinned bar); the most common workflow change is an optimistic row action. Trash is a filter over the same page and source contract — never a separate trash page or table — and soft delete gets an undo toast.
Record (`RecordPage`; copy `Pages/Admin/Reservations/ShowResource.vue`, see `ShowMeeting.vue` for tab deep links and lazy-loaded panels): type eyebrow (`eyebrow` / `eyebrowSuffix` replace it where the record has a type of its own: an institution's type and padalinys, coloured by scope through `institutionScopeTextClass` with the scope in `eyebrowSrLabel`; a meeting's form; an agenda item's type/status coloured by its status role), title and lead beside the identity anchor (photo, logo, date plate, number) → every record-level control in one group beside the title when the measured header has room, below it otherwise (the buttons vertically centred on the title alone and ‹ › on the eyebrow's line when beside) (‹ 3 / 24 ›, primary action, …, ⋯; a meeting's clock and its neighbours are in `MeetingDatePlate`, and an agenda item's `X / Y`, clock and neighbours are in `AgendaItemPlate` instead) → facts, the status card first → `#alert` (`RecordAlert`, messages only) → sections (tabs when ≥2) → Komentarai (`RecordActivity`; change history lives in ⋯) last. Relations are managed here. Merge is a ⋯ / bulk action, never a page.
Facts (`RecordFactStrip`): equal-width cards filling the row. `status` / `statusDetail` make the first card, tinted in its role (`#status` holds `RecordStatusMenu` where the viewer may change it); who sees the record is a `tone` — these tints are established, keep them. The rest go by `size` (`short` / `medium` / `long`: how long a value *can* get), so the order is the same on every record of a type. Values wrap; nothing is cut off behind a hover. Phones show one card of label/value rows. A fact the viewer may edit holds its control (support request assignee). `facts-density="compact"` (institution, meeting and agenda item) makes content-wide one-line cards at every width: when `statusDetail` is present it reads on its own and the status word is for screen readers; without `statusDetail` the status word itself renders in the role colour.
Say a state once: the status card carries it, so no band, empty-section text or second button repeats it, and a list that marks its own rows needs no summary of them above.
Record action bar, in order: the primary action (the record's only brand fill), `nextActions` (steps the record needs; neutral outline, never brand or status-coloured), then dashed, `+ Pridėti` (`fillActions` plus every empty `OverviewSection` with `emptyAction` when the page provides an `OVERVIEW_STATUS_KEY` registry; one addition names itself, two or more share the menu), `#actions`, ⋯. `ShowInstitution.vue` uses `actions-placement="below"` (every step and addition named in a row under the facts), while `ShowAgendaItem.vue` uses `actions-placement="content"` with separate steps and additions (`attention` washes over the type button while the type is missing). An institution's Edit and „Fiksuoti veiklą“ are never in ⋯: recording leads for its own people (`isOwn`), editing for the rest, and the other is an icon button in `#actions`. A meeting's Edit is that icon button whenever „Papildyti“ leads. Inside a record `EmptyState` actions turn outline by themselves (`QUIET_EMPTY_STATE_KEY`); a save or paste button in a section is outline too. Read-only viewers get only what they may use.

## Surface changes returning users would miss
Wrap the entry point of a new or relocated feature with `@/Components/Patterns/SpotlightPopover.vue` when a returning user would miss it unaided. Visible section tabs already show the entry point.
Put it on the control it describes, never on a parent menu: an item inside a menu gets a "New" `Badge` instead, as in `Components/Layouts/Shell/ShellAccountMenu.vue`. Give none to create buttons, standard controls (filters, ⋯) or anything whose label or adjacent text already says it.
Use `useFeatureSpotlight('<feature>-v<n>')` from `@/Composables/useFeatureSpotlight` to persist dismissal per user through the tutorial-progress API. Dismiss when the user engages the feature, including opening its menu. Bump the version when the feature changes enough to surface again. See `Features/Admin/Responsibilities/DutyResponsibilitiesSection.vue`.

## Row actions in a rows view
Use the same actions for rows, tables and detail cards. Wide rows and tables show the labelled action (the next step or Atidaryti), an edit pencil when the viewer may edit, then ⋯. If Redaguoti is the labelled action it appears once. Detail cards use `layout="preview"` for a single labelled action and overflow. Embedded lists can keep actions in the menu with `menuOnly`. Narrow rows fold the actions into ⋯, with Redaguoti first when available. `Collection/CollectionRow` measures its own width (wide from 672px) because rows can also sit beside a preview or inside a record. Hide edit actions until the server confirms the row's update ability.

## Record and row overflow menus
`RecordActionMenu` sorts actions by group, keeps the declared order within each, and draws one separator, before the dangerous ones (`change` and `delete`), in both the dropdown and the phone sheet. Declare each action's `group`: `edit` (open and edit), `work` (record tasks and restore), `view` (timeline, public links, clipboard and history), `personal` (follow), `change` (destructive changes), `delete` (record deletion). Deletion closes the menu. The delete role and deletion keys always end the menu. For other untagged actions, open and edit roles resolve to `edit`, destructive actions to `change`, and the rest to `work`. Keep the record's visible Edit out of ⋯. Use `destructive` to colour destructive actions.

## A tapped link shows it was tapped
Inertia sets `data-loading` on a `Link` while its page loads. `ROW_LINK_CLASS`, `ROW_ITEM_CLASS`, `NavigationTiles`, `EntityLinkCard`, `SectionHeaderAction` and `Button` darken on press and show a ring after 150 ms; pages add nothing. A new kind of link row uses those classes, or `active:` plus `data-loading:u-pending-row` / `u-pending-icon` (`resources/css/admin/surface.css`).
A switch between views of the same content is `ui/control/SegmentedToggle` (equal segments, sliding fill).

## Overview sections share one look
- An `OverviewPage` section uses the default `OverviewSection` heading: sentence case, no icon, the count in a chip beside the title and a muted onward link with a chevron. The link never repeats the count. `variant="home"`, uppercase with an icon, is for record pages only.
- A panel (`CollectionRowList frame="panel"`, `NavigationTiles`, or `PANEL_CLASS` from `Patterns/panel.ts`) holds things you act on and is the one glassy ground; an open `frame="rules"` list is for reading and has no ground and no blur. Sekamos institucijos is the exception and stays a panel.
- Rows use `ROW_LINK_CLASS` or `ROW_PADDING_CLASS`, with `ROW_TITLE_CLASS`, `ROW_SUB_CLASS` and a `size-4` muted leading icon. An institution row leads with `Institutions/InstitutionIcon`, coloured by its `governance_scope` as on its own page; other record types use `EntityTypeMark plain`, never a tinted box. Pass `:row-hover="() => false"` when the row is not one link.
- The large chapter headings on Svetainė sit a level above sections and keep their own size.
- An overview whose parts answer different questions splits them with `Patterns/PageTabs` (tab in the URL, shared filters in `#filters`), see `ShowAtstovavimasStatistika.vue`.

## Record sections share one row and header vocabulary
- A section header's action is `Patterns/SectionHeaderAction` (text-sized, brand; `tone="muted"` beside another), never a `ui/button`: a button makes the header taller than its siblings.
- An empty section that is a tab of its own drops the section header and hangs from the tabs (`ATTACH_TO_RECORD_TABS_CLASS`, the `tabbed` slot prop); see `MeetingAgendaList.vue`.
- A list inside a record section is `Collection/CollectionRowList` + `CollectionRow` (`ROW_PADDING_CLASS`), never a hand-rolled `ul`: `frame="attached"` right under an `OverviewSection` header, whose rule is the box's top; `frame="box"` under a subheading. Plain top-and-bottom rules belong to collection views. The header gap and the attached box's pull share `Patterns/sectionSpacing.ts`.
- A record with tabs passes `sectionQueryKey` (usually `tab`) to `RecordPage`, so each tab is a history entry and a deep link.
- A tab that would only be empty is not shown. Whoever can fill it gets a `fillActions` entry that opens the add sheet; the tab returns, and opens, once the reload brings content (ShowInstitution's Ryšiai is the reference). Failai stays for whoever can upload into it.
- A meeting's result, wherever it is summarised (row, card, preview), is `Meetings/MeetingOutcome` over the `Meeting::outcomeSummary()` fields, never hand-rolled agenda counts or check marks.
- A popover's own action is `ui/popover/PopoverFooterAction`: a full-width foot, uppercase like the date-time picker's „Dabar / Gerai“ (`tone="muted"` for the secondary). It is the one uppercase non-primary button, because it ends the popover rather than sitting among content.

## Index views say each fact once
- `CollectionPage` adds the Ištrinta column and row line in every trash view from `deleted_at`; pages never add their own.
- Nothing repeats within a view: a tag never sits beside the counts it sums up, a column never repeats another, and a detail card never restates what its own section lists.
- The left item beside a detail card is the row with less: no buttons and no tags (`view === 'preview'`). The card carries them.
- Row sub-lines join their parts with a middle dot. Quick filters read `Label · N` through `quickFilterLabel`, and the plain label at zero.
- Status is edited in the detail card or the form, never in a row or table cell. The exception is a list whose main job is that publishing decision: documents, pages, news, calendar events and banners expose inline publishing controls in their rows.
- A record that stopped working gets `rowMuted` and a mark before its name, shows no activity status, and stays reachable through a Būsena filter rather than a column.
- Table columns: the title column takes the width left over (`Collection/tableWidth.ts` adds up the visible columns' `w-*` classes, so give every other column one; the actions column measures itself). A table outside `CollectionResults` uses `Collection/TableFrame.vue` and `useActionsColumn`, which carry the glass ground, the sideways scroll and the pinned actions. Collections offer Sukurta and Atnaujinta through `record-dates`, off by default; a short configuration list (event types, categories, types, responsibilities) is `compact` instead: a table from `md`, rows below, with no view toggle, column menu or date columns; a `sortField` needs both directions in the source's sort options, and then its header sorts.

## Admin visual budget, distinctness and responsiveness
- Budgets: uppercase is for the few things that anchor a screen — the primary creation button (a region's one brand-filled action, a page's `lg` primary, dialog primary confirms), eyebrows, workspace picker labels, record tabs, content publishing options (`contentStatuses` / `bannerStatuses`), goal statuses (`goalStatuses`), and one operating status per model (`operatingStatuses`). Ordinary page headlines (`u-display`), section and `FormPanel` headings, form field labels, section tabs, every other button — outline, ghost, secondary, row actions, filter or preset chips, and admin toolbar controls (Filtrai, Rikiuoti, Išvalyti visus) — and every other tag, chip, resource label (literal name), or status badge are sentence case: pass `voice="sentence"` to `ui/button` and `controlVariants` rather than restyling per page. One brand-filled action per region. Minimum 12px text (11px eyebrows). Table headers are sentence case, without a fill of their own.
- `Patterns/EmptyState` frames itself with the panel glass. `compact` is a section's one-line text, `plain` drops the frame inside a card, sheet, dialog or pane. Don't hand-write a bordered or centred empty text.
- Backgrounds are the named surfaces in `css.md`; the `admin-redesign/no-one-off-fill` lint blocks others.
- Structure comes from hairlines and whitespace. Use the admin radius scale (`rounded-xs`..`2xl`, no `rounded-full` or arbitrary `rounded-[…]`). No shadows, gradients or cards in cards; a bordered box means "an object you act on". Titled panels are `SectionCard`, not raw `ui/card`. Empty sections collapse to one line.
- Distinctness comes from identity (a record's anchor or entity mark), a stated location (a collection's eyebrow names the workspace only, "VISAK", because its headline already names the section; tab title "X · Posėdis · VU SA") and the page-type silhouette, never from per-workspace colours. Editing sits on the tinted `secondary` canvas with a "REDAGUOJI" eyebrow, so viewing never looks like editing. At most one ink band per screen, only with meaning.
- Design widths are 390 · 820 · 1180 · 1440, light + dark. Touch targets ≥44px via `pointer-coarse:`. Nothing hover-only. Sheet forms and collection filters use bottom sheets below `md`. Sticky save bar; filters go in a sheet on mobile.

## Legacy utilities and deprecations
The `admin-redesign/no-legacy-utility` error rule applies to all `Pages/Admin/**` by default. Code kept only for backward compatibility carries `@deprecated` naming its replacement.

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
