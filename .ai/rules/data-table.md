---
paths:
  - 'resources/js/Components/Tables/**'
  - 'resources/js/Components/ui/data-table/**'
  - 'resources/js/Components/Collection/**'
---

# Data Table

## Embedded tables
Build a table for local rows beside its page from `ui/table` (see `RegistrationTable.vue`). Collection pages use
`useCollectionTable` and their collection source for server-side sorting, filtering and pagination.

## Row-hover reveals need a row group
Add `group` to rows built with `ui/table/TableRow.vue` when a cell uses `group-hover:opacity-100`.
Give the trigger `focus-visible:opacity-100` so keyboard users can reach it.
