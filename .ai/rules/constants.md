---
paths:
  - 'resources/js/Components/Patterns/**'
  - 'resources/js/Constants/**'
  - 'resources/js/Pages/Admin/**'
  - 'resources/js/Features/Admin/**'
---

# Constants

## Statuses and entity types each have one presentation source
- A state reads the same word, role and icon everywhere: collection, record, email, notification. Map every state enum once in `Constants/statuses.ts`; admin consumers import the Lucide bindings from `Constants/statusIcons.ts` and render them with `Patterns/StatusBadge`, while public consumers read the icon-free data from `Constants/statuses.ts`; never hand-pick a badge colour per page. Three exceptions, all reading the same map: the state of a record's paperwork is plain icon and word so it cannot be mistaken for a result beside it (`MeetingOutcome` completion is the reference), a detail card may carry status on the record's own icon with `Patterns/StatusMark`, which keeps the word for hover and screen readers, and a row's sub-line states it as `Patterns/StatusText` (icon and word in the role colour, no box).
- Each entity type has one icon and one colour family (`FAMILY`: representation, structure, people, website, …) in `Constants/entityTypes.ts`. Paint it with `familyColor`/`familySurface`, which tone the `--cat-*` hue down, never with the raw token. Rendered by `EntityTypeMark` (or read with `getEntityTypeDefinition`). Use it the same way in title bands, rows, palette results, notifications, Veikla and breadcrumbs.
- One `EmptyState` (first use teaches what this is and offers the first action; "no results" offers clearing filters), content-shaped skeletons, one `TopProgressBar`. Toasts only report the user's own actions; persistent information is an inline band.

## Small tags: pick by what the tag says
What a reservation item waits for is `reservationStepStatuses`, its stored state `reservationResourceStatuses`. A state is `StatusBadge` (`StatusText` in a sub-line, `StatusMark` on the record's icon), a kind of record is `EntityTypeMark`, a unit or count is `Badge secondary`, a property („Naujas narys“) is `Badge outline`, linked names are `PreviewChipList`, a filter to press is `controlVariants`, a public topic is `TagChip`. `Badge` owns its one size: no text or padding classes at the call site. All of them side by side: the `Admin/Design tokens` story `Tags`.

## Record-section building blocks
`SectionHeaderAction`, `sectionSpacing.ts`, `Collection/CollectionRowList` frames, `MeetingOutcome` for meeting results and `ui/popover/PopoverFooterAction` are the one way to draw those parts; the rules are in `js-pages-admin.md` → "Record sections share one row and header vocabulary".
