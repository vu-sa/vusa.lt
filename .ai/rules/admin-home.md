---
paths:
  - 'resources/js/Pages/Admin/ShowAdminHome.vue'
  - 'resources/js/Components/Home/**'
---

# Admin home (Pradžia)

## Pradžia home hierarchy
On Pradžia, keep the community or institution photo beside the greeting on desktop and behind it on phones, with a stronger phone gradient. The greeting precedes the date and optional weather. Allow more space for the seasonal aside from `md`. With a seasonal aside the photo carries one ink scrim that starts at the aside's side and fades out, never a band in the middle or a pale wash, which hides the snow; the aside's text is light in both themes. Keep relative task dates and mark only overdue dates in danger ink.

## One grid with panels
Pradžia is one `lg:grid-cols-[1.65fr_1fr]` grid with Eiti į tiles (`QuickAccess`, `NavigationTiles`, with each workspace's own name, description and `workspaceIcon`) full width below it. Main column: tasks (`AttentionQueue`) → unified `Institucijos` (`HomeInstitutionsSection`, server-merged and deduplicated by id: pending activity requests first and never cut off, then own overdue/approaching, then followed, capped at 5 rows) → meetings (`UpcomingMeetingsList`) → status list ("Viskas tvarkoje", one row per item). Sidebar, on every width (it stacks after the main column on phones): Greiti veiksmai first, then the seasonal tree card below `md` when enabled. Below Eiti į: recently edited records (`RecentlyEditedList`, including institutions) as a panel, then events and news as panels (`SiteContentLists`), which everyone sees because both are public.
Headings, panels and rows follow the shared overview look (`js-pages-admin.md` → "Overview sections share one look"). Statuses sit in the sub-line as `Patterns/StatusText`, never as a tag beside a button. A row with one job ("Fiksuoti veiklą", "Atsakyti") keeps its labelled `CollectionRowActions` beside the title at every width instead of folding it into ⋯. "Show all" lives in the section header (`SectionHeaderAction`), never as a button under the list.
Every list on Pradžia is a panel (`CollectionRowList` `frame="panel"` or `NavigationTiles`), including meetings (and its dialog), recently edited, events and news; only Viskas tvarkoje stays an open status list. Never lay one blur sheet behind the whole page: it hides the winter landscape and smears the shell's banners.

## Greiti veiksmai are rows, Eiti į are tiles
The two must not look alike. "Pranešk apie posėdį" leads in brand ink (without a fill) beside "Posėdžio nebuvo" in one hairline-split row, followed by "Pranešk apie studentų problemą", "Rezervuok VU SA įrangą" and "Kreipkis dėl vusa.lt pagalbos". An unfinished reservation has no section of its own: it becomes the first quick action, "Užbaik rezervaciją" (then the only leading one, with name · items · period), in place of "Rezervuok VU SA įrangą".

## Events and news have different shapes
`SiteContentLists` shows them side by side from `lg`, stacked below it, never as a sideways strip. Events are rows led by a month/day block, without photos. News leads with the newest article's photo, then headline-and-date rows; a missing or broken photo turns the lead into an ordinary row.
