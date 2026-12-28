---
paths:
  - 'app/Models/{Duty,DutyType,Role,ResponsibilityGrant,ResponsibilityExemption}.php'
  - 'app/Actions/ProjectDutyResponsibilities.php'
  - 'app/Actions/MergeDuties.php'
  - 'app/Http/Requests/DutyTypeRequest.php'
---

# Responsibilities

## Duty roles are a projection of responsibility grants
`responsibility_grants` (direct, by duty type, by institution) and `responsibility_exemptions` are the source of truth; `ProjectDutyResponsibilities` rebuilds the `model_has_roles` rows of duties. Never write them through `roles()->attach/sync/detach` or raw inserts: the next projection undoes it. Use `ResponsibilityGrant`, or `$duty->assignRole()/removeRole()/syncRoles()`, which write direct grants. Type and institution grants skip trashed duties. `responsibilities:project --check` reports drift.

## A duty-type grant reaches the type's live subtypes
- Answer "which type grants reach this duty" through `DutyType::withDescendantIds()` / `withAncestorIds()`, never a bare join on `duty_type_id`. A trashed type passes nothing on.
- Moving, trashing or restoring a type reprojects its subtree. `DutyTypeRequest` refuses a move whose gained or lost responsibilities the actor could not grant.
- A type-reachable responsibility holds no `*` or `forceDelete` permission (`TypeGrantablePermissions`), enforced on both the grant and the permission editor.

## A duty can opt out of an inherited responsibility
- Write exemptions through `ResponsibilityExemption`. The projection and resolver skip that duty for all type and institution grants of the role. Direct grants still apply.
- Keep the exemption if its grant or type goes away. An institution merge keeps it with the duty. A duty merge or rename fold keeps the union and rejects a direct grant that would bypass either duty's exemption.
- Both actions require duty update and the ability to grant the role. Exempting a duty uses the self-lockout guard.

## Moving a duty moves its history; a reorganisation splits it
A term's institution is its duty's current one, so changing `duties.institution_id` takes past members and old meetings' representatives along. `UpdateDutyRequest` makes the actor say which it is: a correction moves everything, a reorganisation goes through `SplitDutyHistory`. Institutions are linked by `InstitutionSuccession`, which grants no access, unlike `InstitutionLink`.
