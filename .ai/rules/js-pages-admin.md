---
paths:
  - 'resources/js/Pages/Admin/**'
  - 'resources/js/Features/Admin/**'
---

# Js Pages Admin

## Every admin page is one of seven page types
Pick the shell by what the page is for:
- Overview (starts a day or workspace): `Layouts/OverviewPage`.
- Collection (many of one thing): `Layouts/CollectionPage` + a collection source ([Tables/CLAUDE.md](../../resources/js/Components/Tables/CLAUDE.md)).
- Record (one thing with relations, status or discussion): `Layouts/RecordPage`.
- Form (the content itself; the editor is canonical): `Layouts/FormPage` + `FormSection`.
- Sheet form (≤ ~4 fields, no relations): `Patterns/SheetForm` over its collection.
- Guided flow (occasional task, ≤ ~6 decisions): an ActionWindow flow.
- Workbench (rich editor, Gantt, graph, navigation builder): full-bleed, may have a local side panel.

One canonical page per record: work objects (meeting, institution, duty, user, problem, reservation, form, support request) → record page; content (news, pages, calendar, banners) → its editor. Lists link only there.
Dialog vs sheet vs page: confirming → dialog; small create/edit or preview → sheet (bottom sheet below `md`); shareable or longer than one screen → page.
Only the `SheetHandle` drags a bottom sheet. `SheetContent side="bottom"` and `DrawerContent` add it; a `DialogContent` that docks to the bottom on phones puts one first.

## Collection anatomy
Copy `IndexPages.vue` (admin) or `ShowDocuments.vue` (public filter band). In order: title band (eyebrow, title, lead, one `createAction`) → quick-filter chips → search · Filtrai · view toggle, set apart by space, never by rules → active chips → results toolbar ("Rasta N" · Rikiuoti · Stulpeliai) → results → "Rodyti daugiau" (50 at a time, restored on back).
- The URL carries filters, sort, view and `?item=`. Tenant scope is a visible filter.
- Views are Eilutės · Lentelė · Peržiūra, plus opt-in Kortelės; only Eilutės and Kortelės below `md`, preview from `xl` and the default only for queues.
- Selection uses `selectable` + `#bulk-actions`. The most common workflow change is an optimistic row action.
- Trash is a filter over the same page, never a separate page or table, and soft delete gets an undo toast.

## Record anatomy
Copy `Pages/Admin/Reservations/ShowResource.vue`; see `ShowMeeting.vue` for tab deep links and lazy panels. In order: type eyebrow, title and lead beside the identity anchor (photo, logo, date plate, number) → record controls beside the title when there is room → facts, the status card first → `#alert` (messages only) → sections (tabs when ≥2) → Komentarai last. Change history lives in ⋯. Relations are managed here. Merge is a ⋯ or bulk action, never a page.
- `eyebrow` / `eyebrowSuffix` replace the type where the record has its own: an institution's type coloured by scope (`institutionScopeTextClass`, with `eyebrowSrLabel`), a meeting's form, an agenda item's type or status. Clock and neighbours sit in `MeetingDatePlate` and `AgendaItemPlate`.
- Facts (`RecordFactStrip`) are equal-width cards filling the row. `status` / `statusDetail` make the first card, tinted in its role; who sees the record is a `tone`. The rest go by `size` (how long a value *can* get). Values wrap, phones show one card of label/value rows, and a fact the viewer may edit holds its control. `facts-density="compact"` makes one-line cards.
- Say a state once: the status card carries it, so no band, empty text or second button repeats it.
- Action bar, in order: the primary action (the only brand fill), `nextActions` (neutral outline), then dashed `+ Pridėti` (`fillActions` plus every empty `OverviewSection` with `emptyAction`), `#actions`, ⋯. `ShowInstitution.vue` uses `actions-placement="below"`, `ShowAgendaItem.vue` `"content"`.
- An institution's Edit and „Ar vyko posėdis?“ are never in ⋯: recording leads for its own people (`isOwn`), editing for the rest, the other is an icon button. A meeting's Edit is that icon button whenever „Papildyti“ leads.
- Inside a record, `EmptyState` actions and section save or paste buttons are outline. Read-only viewers get only what they may use.
- Institution records open Santrauka at every viewport, and phones use a sticky single-section selector. Duties stay a section of their own, and institution-wide discussion lives in Komentarai. Keep an emptied optional section visible for the current visit.

## Surface changes returning users would miss
Wrap the entry point of a new or moved feature with `@/Components/Patterns/SpotlightPopover.vue`, on the control it describes, never on a parent menu: an item inside a menu gets a "New" `Badge` (`Components/Layouts/Shell/ShellAccountMenu.vue`). None for create buttons, standard controls, visible tabs or anything whose label already says it.
`useFeatureSpotlight('<feature>-v<n>')` persists dismissal per user. Dismiss when the user engages the feature, and bump the version when it changes enough to show again. See `Features/Admin/Responsibilities/DutyResponsibilitiesSection.vue`.

## Row actions
Rows, tables and detail cards share the same actions. Wide rows and tables show the labelled action (the next step or Atidaryti), an edit pencil when the viewer may edit, then ⋯; Redaguoti never appears twice. Detail cards use `layout="preview"`, embedded lists `menuOnly`. `Collection/CollectionRow` measures its own width (wide from 672px); narrow rows fold actions into ⋯, Redaguoti first. Hide edit actions until the server confirms the row's update ability.

`RecordActionMenu` sorts by each action's `group` and draws one separator before the dangerous ones: `edit`, `work` (tasks and restore), `view` (timeline, public links, clipboard, history), `personal` (follow), `change` (destructive changes), `delete`. Keep the record's visible Edit out of ⋯. `destructive` colours an action.

## A tapped link shows it was tapped
`ROW_LINK_CLASS`, `ROW_ITEM_CLASS`, `NavigationTiles`, `EntityLinkCard`, `SectionHeaderAction` and `Button` react to Inertia's `data-loading`; pages add nothing. A new kind of link row uses those classes, or `active:` plus `data-loading:u-pending-row` / `u-pending-icon`.
A switch between views of the same content is `ui/control/SegmentedToggle`.

## Overview sections share one look
- `OverviewSection`'s default heading: sentence case, no icon, the count in a chip and a muted onward link that never repeats the count. `variant="home"` is for record pages only.
- A panel (`CollectionRowList frame="panel"`, `NavigationTiles`, or `PANEL_CLASS`) holds things you act on; an open `frame="rules"` list is for reading and has no ground. Sekamos institucijos stays a panel.
- Rows use `ROW_LINK_CLASS` or `ROW_PADDING_CLASS`, with `ROW_TITLE_CLASS`, `ROW_SUB_CLASS` and a `size-4` muted leading icon: `Institutions/InstitutionIcon` for an institution, `EntityTypeMark plain` for the rest, never a tinted box. Pass `:row-hover="() => false"` when the row is not one link.
- The large chapter headings on Svetainė keep their own size.
- An overview whose parts answer different questions splits them with `Patterns/PageTabs`, see `ShowAtstovavimasStatistika.vue`.

## Record sections share one row and header vocabulary
- A section header's action is `Patterns/SectionHeaderAction`, never a `ui/button`, which makes the header taller than its siblings.
- An empty section that is a tab of its own drops the header and uses a framed `EmptyState` (`MeetingAgendaList.vue`). A tab that would only be empty is not shown: whoever can fill it gets a `fillActions` entry, and the tab opens once it has content. Failai stays for whoever can upload.
- Closed section lists are `CollectionRowList frame="panel"` with `CollectionRow`; pass `content-ruled` when the body supplies its own boundary.
- A record with tabs passes `sectionQueryKey` (usually `tab`), so each tab is a history entry and a deep link.
- A meeting's result is `Meetings/MeetingOutcome`, never hand-rolled counts.
- A popover's own action is `ui/popover/PopoverFooterAction`, the one uppercase non-primary button.

## Index views say each fact once
- `CollectionPage` adds the Ištrinta column in trash views; pages never add their own.
- A tag never sits beside the counts it sums up, a column never repeats another, and a detail card never restates what its section lists. The left item beside a detail card (`view === 'preview'`) has no buttons and no tags.
- Sub-lines join their parts with a middle dot. Quick filters read `Label · N` through `quickFilterLabel`, and the plain label at zero.
- Status is edited in the detail card or the form. Exception: documents, pages, news, calendar events, banners and quick links publish from the row.
- A record that stopped working gets `rowMuted` and a mark before its name, and stays reachable through a Būsena filter.
- Give every table column but the title a `w-*` class; the title takes the rest (`Collection/tableWidth.ts`). A table outside `CollectionResults` uses `Collection/TableFrame.vue` and `useActionsColumn`.
- Collections offer Sukurta and Atnaujinta through `record-dates`; a short configuration list is `compact`. A `sortField` needs both directions in the source.

## Visual budget
- Uppercase is only for the primary creation button, a page's `lg` primary, dialog primary confirms, eyebrows, workspace picker labels, and the statuses in `contentStatuses` / `bannerStatuses` / `quickLinkStatuses`, `goalStatuses` and `operatingStatuses`. Everything else is sentence case (`voice="sentence"`): headlines, panel headings, labels, tabs, other buttons, toolbar controls, chips, badges and table headers, which have no fill.
- One brand-filled action per region.
- Structure comes from hairlines and whitespace: no shadows, gradients or cards in cards. A bordered box means "an object you act on". Titled panels are `SectionCard`. `rounded-full` only for `TaskCountBadge`.
- `Patterns/EmptyState` frames itself. `compact` is a section's one-line text, `plain` drops the frame inside a card, sheet, dialog or pane. Don't hand-write an empty text.
- `EmptyState` without an `icon` shows the turtle. Leave the icon out where nothing exists yet or everything is done and it is the screen's only one; pass an icon for trash, errors, no access and a preview section, and `mode="no-results"` for a search or filter.
- Distinctness comes from a record's identity mark, a stated location (the eyebrow names the workspace only; tab title "X · Posėdis · VU SA") and the page type, never from per-workspace colours. Editing sits on the tinted canvas with a "REDAGUOJI" eyebrow. At most one ink band per screen.
- Design widths are 390 · 820 · 1180 · 1440, light and dark. Touch targets ≥44px via `pointer-coarse:`. Nothing hover-only. Sheet forms and filters are bottom sheets below `md`.
- Code kept only for backward compatibility carries `@deprecated` naming its replacement.

## Scroll
The admin shell scrolls inside `div[data-slot="admin-scroll-area"]` (`scroll-region`), which Inertia resets on every visit.
- Never add `preserveScroll: true` to links, tabs, breadcrumbs or catalog items that make a server visit. Record tabs change without a request and handle scroll themselves.
- Use it for inline row changes, `SheetForm` submits, small sub-mutations on a record (an uploaded document) and saving an edit form in place.
