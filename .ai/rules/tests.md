---
paths:
  - 'tests/**'
  - 'database/factories/**'
---

# Tests

## Factories
Model factories live in `database/factories/`. Follow `tests/CLAUDE.md` for pivot namespaces and bilingual fixtures.

## Search indexing is nulled by default in tests
See `tests/CLAUDE.md` under 'Test performance patterns' for search indexing and fixtures.

## Duty::factory()->has(Institution::factory()->state(...)) silently drops the state override
`Duty::factory()->has(Institution::factory()->state(['tenant_id' => $x]))->create()` does NOT pin the created institution's tenant_id to $x — it ends up with whatever `InstitutionFactory`'s own default (`Tenant::factory()`) produces instead. `has()` does not create a `BelongsTo` parent, so use `for()` to set the institution.
