---
paths:
  - 'app/**'
  - 'tests/Feature/System/DutiableDetachConventionTest.php'
---

# App

## Bulk updates rewrite `updated_at`
Many timestamp columns are `ON UPDATE current_timestamp()`, so even a `DB::table()->update()` in a command, action or seeder changes them. Keep them with `'updated_at' => DB::raw('updated_at')`; details in `.ai/rules/migrations.md`.

## Build URLs with the URL helpers
Use `route()` or `tenantRoute()` for internal links. To change an existing URL, use `Uri::of($url)->withHost(...)->withQuery(...)` so parsing and encoding stay with Laravel.

## Authorization reads go through ModelAuthorizer's permission-scoped API
Policies, controllers, form requests and services must resolve authorization with
`$authorizer->scope($user, $permission)` (or `allows()` / `tenants()` / `duties()`), never from
ambient state on the service. See `.ai/rules/services.md`, "ModelAuthorizer has no ambient state".

## A duty's end_date is the last day in office (inclusive)
`dutiables.end_date` is the last active day: a term is in force while `end_date IS NULL OR DATE(end_date) >= today` (or `>= $date` for point-in-time checks). Always compare with `whereDate(..., '>=', today())` / `'<', today()` — never against `now()`, which ends access at the date's midnight, a day early.
- Ending someone right now writes yesterday's date; "ends today" means today is still their last day.
- Caches of a user's authority expire at the start of the day after their nearest end date (`AuthorityCacheExpiry`).
- Check-ins (`institution_check_ins.end_date`) count their last day too. Cadences and calendar events have their own date semantics.

## Never detach() a relation backed by the dutiables pivot
Delete dutiable rows through the model layer (`$user->dutiables()->get()->each->delete()`, see `ForceDeleteRecord`). `detach()` on the `->using(Dutiable::class)` relations does fire model events, but a relation declared without `->using()` would delete raw rows and skip `DutiableChanged` and the ex-officio cascade. Guarded by `tests/Feature/System/DutiableDetachConventionTest.php`, which forbids `duties()->detach(`/`users()->detach(` under `app/` and creating terms through `attach()` or `attachAudited()`.

Use `DutyAssignmentService::startTerm()` and `DutyAssignmentService::endTerms()` as the only entry points for starting and ending manual terms.
Use `Dutiable::overlapping()` for new manual terms and `DutyAssignmentService::validateTermEdit()` when changing dates or tenant on an existing row, locking institutions before duties before dutiable rows.
Use `DutyAssignmentService::exceedsTenantQuota()` as the only tenant seat counter for quota enforcement.

## Ex officio seats
A root term has one attached seat per target rule, mirroring its dates and resolved tenant synchronously through `ReconcileExOfficioSeats`. Seats never grant further seats. Rules are changed through `SyncExOfficioTargets`: removing a rule ends seats immediately, making yesterday the last day for earlier starts and withdrawing seats starting today or later. Subsequent sync ignores that target, and ended seats stay locked until `DetachExOfficioSeat` releases them, which is refused while the rule exists. Ended history is created only by explicit review. Institution-closed rows are immutable, and reopened seats resume after closure without backdating.
