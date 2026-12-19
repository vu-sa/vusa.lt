---
paths:
  - 'resources/js/Pages/Admin/ShowAdminHome.vue'
  - 'resources/js/Components/Home/**'
---

# Admin home (Pradžia)

## Pradžia home hierarchy
On Pradžia, keep the community or institution photo beside the greeting on desktop and behind it on phones, with a stronger phone gradient. The greeting precedes the date and optional weather. Allow more space for the seasonal aside from `md`. Use the opt-in `editorial` presentation for sentence-case section headings without decorative icons and muted onward links. Keep relative task dates and mark only overdue dates in danger ink.

## One grid with ruled lists
Pradžia is one `lg:grid-cols-[1.65fr_1fr]` grid with Eiti į tiles (`QuickAccess`, `HomeTileGrid`) in the sidebar below quick actions. Main column: tasks and activity requests use separate ruled groups → institutions → meetings → status list. Events and news occupy separate image strips below the grid. Use one fixed blur layer behind Pradžia when weather is on. Keep translucent panels and padded hover areas. Sidebar, on every width (it stacks after the main column on phones): Greiti veiksmai first, then the seasonal tree card below `md` when enabled, then Eiti į. Followed and recently edited records share a row below the work grid.
Each work list is an `OverviewSection` with `content-ruled` over a `CollectionRowList frame="rules"`; a row that is one link uses `ROW_LINK_CLASS`. Statuses sit in the sub-line as `Patterns/StatusText`, never as a tag beside a button. Greiti veiksmai use a two-column grid with a full-width first tile for odd counts: "Pranešk apie posėdį" leads in brand ink (without a fill) alongside "Posėdžio nebuvo" as separate tiles, followed by "Pranešk apie studentų problemą", "Rezervuok VU SA įrangą" and "Kreipkis dėl vusa.lt pagalbos". An unfinished reservation has no section of its own: it becomes the first quick action, "Užbaik rezervaciją" (as the only leading brand action, with name · items · period), in place of "Rezervuok VU SA įrangą". A row with one job ("Fiksuoti veiklą", "Atsakyti") keeps its labelled `CollectionRowActions` beside the title at every width instead of folding it into ⋯. "Show all" lives in the section header (`SectionHeaderAction`), never as a button under the list.
