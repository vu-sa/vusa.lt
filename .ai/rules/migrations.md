---
paths:
  - 'database/migrations/**'
  - 'database/schema/**'
  - 'database/settings/**'
---

# Migrations

## Preserve the existing schema when changing a column
Inspect the schema with Boost's `database-schema` or `vendor/bin/sail artisan db:table <table>`. Use Boost's `database-query` for read-only data checks. Restate every existing column modifier you intend to keep when changing a column, since omitted modifiers are dropped.

## Two-release changes: mark the scaffolding, remove it behind a guard
When a change needs a transition (backfill + read fallback, old and new keys side by side, a legacy upload mode), ship it in two releases. Mark every transitional piece, in app code, frontend and migrations alike, with a one-line `Transitional(<slug>): remove when <condition>` comment, so `grep -rn 'Transitional(<slug>)'` lists everything the second release deletes.
- The condition is a production state you can check (a `--status` command or a query), never a date.
- The removal release's migration re-checks that state and throws if it does not hold. Staging runs it against restored prod data first, so a failed guard surfaces there.
- A data-only migration that calls scaffolding classes breaks once they are deleted. In the removal release, delete that migration and its test instead of leaving it dangling. Prod and staging already record it in `migrations`, and a fresh database has no data for it to touch. Schema migrations are never deleted this way.

## Migration tests are temporary; prune them with their migration
A test in tests/Feature/Migrations <!-- ref-ignore --> proves a data migration on prod-shaped data before it deploys. Once production has run the migration, delete both together; never leave one without the other.

## Squash into two schema dumps, never with `--prune`
Fresh databases load `database/schema/mysql-schema.sql` or, in tests, `sqlite-schema.sql`, then run the files in `database/migrations`. Existing databases ignore the dumps. Squash only when production has run every migration being removed.
- Dump from empty scratch databases migrated from scratch, one per driver, not from a developer's database. `schema:dump --prune` deletes the whole folder, including migrations production has not run yet; delete the squashed files by hand.
- Before dumping, delete the `database/settings` rows from the scratch `migrations` table. A dump holds no data, so a settings migration recorded as run leaves a fresh database without its settings.
- Merge the settings migrations into one file that adds only the settings that are missing.
- Rows a migration inserted are lost too. Reference data belongs in a seeder called from both `TestSeeder` and `DatabaseSeeder`.

## Many timestamp columns carry ON UPDATE current_timestamp()
Dozens of columns (e.g. `institutions.updated_at`) are defined `ON UPDATE current_timestamp()`, so MariaDB rewrites them on any row update — even `DB::table()` / `toBase()`, which skip Eloquent. A data fix that must keep timestamps sets the column to itself in the same statement: `->update([..., 'updated_at' => DB::raw('updated_at')])`. Check `SHOW CREATE TABLE` before claiming a write leaves timestamps alone, and test the write inside a rolled-back transaction.
