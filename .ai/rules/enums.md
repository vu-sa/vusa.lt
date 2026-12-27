---
paths:
  - 'app/Enums/**'
---

# Enums

## Enum backing values must be what the database stores
The TypeScript transformer exports each enum's *backing value* to `resources/js/Types/enums.ts`. A value that differs from the persisted string (`'MODERN'` for a stored `modern`) never matches the column, and `::from()` throws.

Run `sail artisan typescript:transform` after touching an enum and check the diff.

An allowlist that resolves a class from user input belongs on the enum (`AllowedFileablesEnum::classFor()`), never in a separate `const`.
