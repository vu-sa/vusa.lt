---
paths:
  - 'app/Http/Controllers/Admin/UserController.php'
  - 'app/Policies/UserPolicy.php'
  - 'app/Http/Requests/UpdateUserRequest.php'
  - 'app/Models/User.php'
  - 'app/Http/Middleware/UpdateLastAction.php'
  - 'app/Http/Resources/UserRowResource.php'
---

# Users

## User administration follows duty history
Tenant-scoped user administration reaches people with a past, current, or scheduled duty in an authorized tenant; never include or authorize dutyless, roleless users through the general user index/editor. Keep global candidate discovery and assignment in the duty-user wizard. Existing names are super-admin-only; duty changes remain limited to the actor's authorized tenants.

## Login recency and updated_at
Tenant-level representative summaries send `LoginRecency` (week, month, stale, never) rather than raw timestamps. Raw `users.last_action` is sent only to super admins on the Nariai list (never to non-super-admins, show/edit, or the search index; Nariai sorts by it server-side). `users.updated_at` has no `ON UPDATE` (2026-11-13 migration), and `User::save()` skips timestamps when only settings, tokens or presence changed (`UNTIMESTAMPED_ATTRIBUTES`), so "Atnaujinta" stays an edit time. The heartbeat in `UpdateLastAction` runs under `User::withoutTimestamps()`, because an Eloquent builder `update()` adds `updated_at` by itself.
