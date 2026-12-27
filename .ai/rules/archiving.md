---
paths:
  - 'app/Contracts/{Archivable,LockedByArchive,KeepsHistory}.php'
  - 'app/Models/Traits/HasArchive.php'
  - 'app/Support/Archive/**'
  - 'app/Actions/Archive/**'
  - 'app/Http/Traits/ArchivesRecords.php'
  - 'resources/js/Components/Archive/**'
---

# Archiving

## Has history: archive. Created by mistake: delete
`archived_at` (`HasArchive`) makes a record read-only for everyone, super admins included, until it is unarchived. Hiding is a separate thing: `is_public` on institutions, `is_reservable` on resources.
Models implementing `KeepsHistory` refuse the trash while `historyCounts()` finds anything; `DeleteOrArchiveDialog` offers archiving instead.

## The lock is in `Gate::before`, so creates need their own check
`ArchiveLock` denies every ability except `view*`, `follow`, `unarchive`, `restore` and `forceDelete`. A write that authorizes only `view`, or takes its parent from the payload, calls `ArchiveLock::authorize()` or validates with `SoftDeleteRules::existsOpen()` (`existsOpenOrHeld()` where a record may keep an archived choice).
A child model implements `LockedByArchive` and locks only when all its parents are archived, so a joint meeting stays editable while one body is live. `ArchiveRouteCoverageTest` walks every changing admin route.

## Archived types keep giving their responsibilities
Archiving a duty type only stops offering it. Filtering archived types out of the responsibility projection would take access away from people.
