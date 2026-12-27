---
paths:
  - 'app/Services/**'
---

# Services

## ModelAuthorizer has no ambient state: every read takes (User, permission)
`scope($user, $permission)` returns an immutable `App\Services\Authorization\PermissionScope` (`granted`, `isAllScope`, `duties`, `tenants`); `allows()`, `tenants()` and `duties()` are thin readers. The binding is `scoped()`, so the memo cannot outlive a request. `AuthorizerApiConventionTest` keeps the old stateful API out.
- **A permission the actor does not hold resolves to zero tenants.** Never fall back to the tenants they hold any duty in: that was the escalation in issue #621.
- **A resolved scope answers one permission.** Never cache it or pass it around as the actor's scope generally. Resolve each permission you mean; the memo makes that free.
- Tenant access comes from not-ended duties only (`loadDuties()`), never from `User::tenants()`, which covers every duty ever held. For "the units I am in" outside a permission check, use `User::current_or_upcoming_tenants()`.

## resetCache() clears one user, not the global permission cache
`ModelAuthorizer::resetCache($user)` clears that user's `auth:duties:{id}`. Spatie's own methods (`assignRole`, `syncPermissions`, …) already flush the shared cache. Pass `flushGlobal: true` only when changing role or permission pivot rows without them, as `AccessChangeAnalyzer` does.

## FileUsageScanner: decode the stored value, never enumerate needle encodings
One upload path is stored in many forms (JSON escapes, percent encoding, HTML entities, NFC/NFD). SQL narrows on runs every encoding leaves intact (`FileReferenceMatcher::coarseNeedles()`); PHP then decodes each candidate and matches the whole path (`FileReferenceMatcher::matches()`).
- For a new storage form, extend the decoding, never add needle variants (`tests/Unit/Services/FileReferenceMatcherTest.php`).
- Every column that can hold an upload URL belongs in `FileUsageScanner::targets()`, every ContentPart type included (`tests/Feature/Services/FileUsageScannerTest.php`).
- Only vusa.lt hosts count, bare filenames never do, and legacy `/uploads/<path>` counts only when no file exists at `public/<path>`.
- No result cache and no swallowed query exceptions: both make a used file read as "safe to delete". No static cache in owner resolution either; tests reuse ids.

## A model whose visibility is more than tenant plus permission gets one access service
`MeetingAccessService` and `DutyAccessService` each hold one model's policy check, database list query and search filter. Never re-derive the rule in a controller or index query; extend `tests/Feature/Admin/Search/SearchVisibilityParityTest.php` when it changes. Plain tenant-owned models stay on `ModelPolicy` and `TanstackTableService::applyPermissionFiltering`.

## Meeting scope and visibility
Read `.ai/rules/meetings-agenda.md` before changing `InstitutionScopeResolver`, `MeetingCompletionService` or `VoteStatisticsCalculator`.

## Institution relationships resolve in one place, from two link tables
Only `InstitutionRelationService` expands `institution_links` / `institution_type_links` into related institutions. Access, Typesense keys, the Gantt and the graph all read it.
- Link S → T: S sees T (authorized); T lists S, authorized only when `mutual`. Kind (`InstitutionRelationKind`) is descriptive, never access.
- Type link X → Y is bounded by its `scope` (`InstitutionTypeLinkScope`): `same_tenant`; `main_to_units` (X in pagrindinis → Y in padaliniai); `all_tenants`. X = Y relates same-type institutions. `cross_tenant` in payloads is per pair: the two sit in different tenants.
- A link's `passes` sends accepted agenda items from T (seen) to S (sees); `mutual` never reverses it and `kind` never implies it. Read it through `passRules()`, which combines every link of a pair.
- Any change to what feeds it (a link, a type assignment, an institution's tenant or trash state, a tenant's type, a type's trash state) calls `InstitutionRelationService::flush()`; that one version bump retires every derived cache.
- Managing links takes the global `relationships.{create,update,delete}.*` permission only: a link grants access across tenants.

## Every Graph createLink body sets retainInheritedPermissions(true)
The PHP SDK defaults it to false, and SharePoint then strips the folder's permissions from the file on its first share. Nothing restores them later, not even revoking the link.
