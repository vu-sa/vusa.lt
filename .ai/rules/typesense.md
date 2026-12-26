---
paths:
  - 'app/Services/Typesense/**'
  - 'app/Console/Commands/GenerateTypesenseSearchKey.php'
  - 'app/Models/**'
  - 'config/scout.php'
  - 'resources/js/Search/**'
---

# Typesense

## Choose the search source by model and visibility
Scout defaults to `database` (`SCOUT_DRIVER`). Models that override `searchableUsing()` select their engine explicitly. Browser search and Typesense admin collections use scoped keys. Trash collections read from the database, including for indexed models.

## Typesense narrows, the policy decides
A search list may only narrow what the user sees; opening any record is always authorized live by its policy (view / viewSummary / follow).
- Index facts, never settings-dependent conclusions: store e.g. `institution_type_ids`, `is_active`, `type_ids`, and build the scoped key's public clause from current settings in TypesenseScopedKeyService (`public_rows`). A settings change then needs no reindex — the cached key carries `visibility_version`.
- A key filters on indexed access facts, never on record id lists: private agenda items reuse `MeetingAccessService::searchFilter()`, so the key's cost and size stay flat as items grow. Revoking access reaches the next issued key; one a browser holds lives to its `expires_at` (≤ `KEY_EXPIRY`, cut short by `AuthorityCacheExpiry`).
- A new fact embedded from a relation needs a reindex path: relation changes go through `auditRelationChange()` → `SearchRelationChanged` → `SyncRelationSearchIndex`.
- A document built from child rows needs their writes too: a vote or agenda item reaches the meeting through `SyncMeetingOutcomeIndex`, after commit and under `MeetingSearchLock`.
- A field only shown, never searched or sorted, is `'index' => false, 'optional' => true`, and only what every row a key admits may see goes in: counts over public items, never private ones or member history; load the rest on demand behind the policy.
- `exclude_fields` only hides a field from results: any key holder can still filter on an indexed field and learn its value. Institutions' `activity_status` is filterable for the global readers' facet, so it must only ever carry a coarse, non-sensitive status (never names, notes or dates).
- Keep `tests/Feature/Admin/Search/SearchVisibilityParityTest.php` green: rows a key admits must equal the rows the policy allows (`viewSummary` for meetings, agenda items and institutions; `view` for duties, whose database list it checks too). Extend it when adding a visibility rule.

## Deploy applies collection schema changes
The deploy runs `search:reindex` after the site is online. It applies field additions, removals and compatible attribute changes in place. Field type changes and changes involving the default sorting field recreate the affected collection. Use `search:reindex --dry-run` to preview the plan or `--fresh` to force recreation.

## Regenerate the Typesense search-only key after renaming public collections
Typesense API keys bake in the collection list at creation. Renaming/adding a public collection (e.g. news → public_news) does NOT update the existing key — searches against the new name get 401 while old names keep working, so only some pages break. After any change to TypesenseCollectionConfig::PUBLIC_COLLECTIONS, regenerate with `sail artisan typesense:generate-search-key` (confirm prompt; pipe `y` when non-interactive) and do the same on production.
