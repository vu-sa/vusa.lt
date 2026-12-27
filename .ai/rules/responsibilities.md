---
paths:
  - 'app/Models/{Duty,DutyType,Role,ResponsibilityGrant}.php'
  - 'app/Actions/ProjectDutyResponsibilities.php'
  - 'app/Actions/MergeDuties.php'
  - 'app/Http/Requests/DutyTypeRequest.php'
---

# Responsibilities

## Duty roles are a projection of responsibility grants
`responsibility_grants` (direct, by duty type, by institution) is the source of truth; `ProjectDutyResponsibilities` rebuilds the `model_has_roles` rows of duties. Never write them through `roles()->attach/sync/detach` or raw inserts: the next projection undoes it. Use `ResponsibilityGrant`, or `$duty->assignRole()/removeRole()/syncRoles()`, which write direct grants. Type and institution grants skip trashed duties. `responsibilities:project --check` reports drift.

## A duty-type grant reaches the type's live subtypes
- Answer "which type grants reach this duty" through `DutyType::withDescendantIds()` / `withAncestorIds()`, never a bare join on `duty_type_id`. A trashed type passes nothing on.
- Moving, trashing or restoring a type reprojects its subtree. `DutyTypeRequest` refuses a move whose gained or lost responsibilities the actor could not grant.
- A type-reachable responsibility holds no `*` or `forceDelete` permission (`TypeGrantablePermissions`), enforced on both the grant and the permission editor.
