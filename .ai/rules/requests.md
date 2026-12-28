---
paths:
  - 'app/Http/Requests/**'
---

# Requests

## A class-level `create` check does not scope the owning FK
`HasCommonChecks::create()` only asks whether the user holds `{resource}.create.padalinys` *somewhere* — it is tenant-agnostic. So `can('create', X::class)` alone is never enough on a store endpoint that reads its owning tenant or parent from the payload.

Two helpers exist for this; use them instead of hand-rolling:
- `App\Http\Requests\Concerns\ValidatesTenantScope::tenantIdInAuthorizedScope($permission)` — for a `tenant_id` rule.
- `App\Rules\WithinAuthorizedTenantScope($parentModel, $permission, $this->user())` — when the tenant is reached through a parent (e.g. a changed `institution_id` on `UpdateDutyRequest`).

`tests/Feature/System/TenantScopedRequestConventionTest.php` checks top-level `tenant_id` rules and records where a different scope check applies.

When the parent has no tenant_id (Meeting, Reservation), authorize the parent object in `authorize()` instead, and `return true` when it does not resolve so the `exists` rule reports it as a validation error rather than a 403.

Pick the ability by what the role actually holds: StoreTaskRequest checks `view` on the taskable, not `update`, because student reps hold `tasks.create.padalinys` with only `institutions.read.own`.

## Look up request IDs before validation with the request model helpers
Use `$this->model('record_id', Record::class)` for a single ID and `models()` for an ID list, always with an explicit class. <!-- ref-ignore -->
Use `modelOrFail()` when a missing record should still return 404.
Reject arrays with scalar validation or authorization, and apply defaults only when the field is absent.

## `exists` on a soft-deletable table needs `withoutTrashed()`
A bare `exists` passes a trashed id that Eloquent then resolves to null: a 500. For archivable records use `SoftDeleteRules::existsOpen()`.
