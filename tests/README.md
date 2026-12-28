# VU SA Test Suite

**Framework**: Pest with Laravel Sail. **Database**: SQLite in memory. **Search**: Scout's engine is nulled unless a test calls `usesTypesense()`.

The suite has about 5,900 tests, run with `--parallel` locally and sharded across four runners in CI. This file covers commands, the environment and how the tree is organised. Patterns for writing new tests (controller skeleton, helpers, factories, performance) are in [CLAUDE.md](CLAUDE.md).

## Authorization status codes

A refused request answers differently depending on how it arrives:

### Direct Requests (no Inertia headers)

- **GET requests** to protected pages return `403` status code
- **POST/PUT/DELETE requests** to protected endpoints return `403` status code

### Inertia Requests (with X-Inertia header)

- **Any request** returns `302` redirect with error flash message in session

### Test Patterns

#### Testing Unauthorized Access

```php
// Direct request - expect 403
test('cannot access protected page', function () {
    asUser($user)->get(route('protected.page'))->assertStatus(403);
});

// Inertia request - expect 302 redirect (typically back to form with flash message)
test('cannot perform protected action via inertia', function () {
    asUserWithInertia($user)->post(route('protected.action'), $data)
        ->assertRedirect();
        // Flash messages are typically handled by the application
});
```

#### Testing Authorized Actions

```php
// Successful operations (typically use Inertia in real app)
test('can perform authorized action', function () {
    asUserWithInertia($authorizedUser)->post(route('action'), $data)
        ->assertRedirect(); // or assertStatus(302/303)
});
```

#### Testing Failed Operations (Business Logic)

```php
// When testing operations that should fail due to business rules:
test('cannot update resource in invalid state', function () {
    asUserWithInertia($authorizedUser)->post(route('update.action'), $data)
        ->assertRedirect(); // Gets redirected with error message

    // Don't use followRedirects() if you expect the operation to fail
    // The redirect may return 409 or other conflict statuses

    // Instead, verify the operation actually failed:
    expect($model->fresh()->status)->toBe('unchanged');
});
```

#### Helper Functions

- `asUser($user)` - Direct request without Inertia headers
- `asUserWithInertia($user)` - Request with Inertia headers (simulates in-app navigation)

**Important**:

- Never expect both `assertStatus(403)` and `assertRedirect()` in the same test - 403 responses don't redirect
- When testing failed operations, use `assertRedirect()` but avoid `followRedirects()` if business logic conflicts are expected
- Use correct roles for tests: check permissions in `database/seeders/ResponsibilitySeeder.php`

## Quick Start

```bash
# Run all tests
./vendor/bin/sail artisan test

# Run specific test file
./vendor/bin/sail artisan test tests/Feature/Auth/AuthControllerTest.php

# Run with coverage
./vendor/bin/sail artisan test --coverage

# Parallel execution (faster)
./vendor/bin/sail artisan test --parallel

# Test Impact Analysis (Tia) is on by default locally — reruns only affected
# tests and replays the rest. Force a full run or rebuild the graph when needed
# (TIA flags go before --parallel, or ParaTest rejects them):
./vendor/bin/sail artisan test --no-tia --parallel
./vendor/bin/sail artisan test --fresh --parallel
```

## Test Environment

ParaTest is pinned to 7.27.5: 7.28 returns grouped file arrays that Pest 5.3.5's parallel runner cannot read. Revisit the pin when upgrading Pest.

Run backend and browser Pest suites sequentially: the browser plugin shares its Playwright server state between runs.

### Reservation row-lock tests

The optional MariaDB tests use two connections to a temporary database to check competing capacity
claims and approval permissions after an edit. They require Sail's database service and permission
to create and drop databases; the generated database is removed after each test.

```bash
./vendor/bin/sail exec -e RUN_MYSQL_CONCURRENCY_TESTS=1 laravel.test vendor/bin/pest --no-tia --compact tests/Feature/Admin/Reservations/ReservationResourceConcurrencyTest.php
```

Without `--no-tia` Pest replays the cached "skipped" result. The default SQLite suite skips them, because it
cannot exercise MySQL row locks; CI runs them against MariaDB in a separate step of the first PHP shard.

### Local Development

- Uses Docker services via Laravel Sail (MySQL, Redis, Typesense)
- Admin operations use database driver
- Public search would use Typesense in production

### CI/CD Environment

- SQLite in-memory database for PHP tests
- Scout's search engine is nulled by default (`TestingServiceProvider`) — no external
  services required for the default path. `SCOUT_DRIVER=database` in phpunit.xml only
  covers models that don't hardcode Typesense in `searchableUsing()`; the ~14 that do
  (`User`, `News`, `Page`, `Document`, …) are covered by the null engine instead.
- Tests that actually assert on search results or index state call `usesTypesense()`
  (`tests/Pest.php`) in `beforeEach()` and require a running Typesense (Sail provides
  one locally, CI starts one) — see `tests/CLAUDE.md`'s "Test performance patterns".

### Search Testing Architecture

- **TypesenseSearchTest.php**: Tests configuration and model searchability without
  needing the real engine (`shouldBeSearchable()`, `toSearchableArray()`) — no
  `usesTypesense()` call.
- **`tests/Feature/Search/*`**: Assert on actual index state (`::search()->raw()`,
  `->searchable()`) — these call `usesTypesense()` and need a running Typesense.
- **Configuration testing**: Validates Typesense config without a connection.

### Search Architecture in Production

- **Public search and admin collections**: Typesense, queried from the browser with scoped keys
- **Trash views and models without a Typesense override**: Database driver

## Simulations

For bugs that build up over time or across features, which a single-action test can't see. Each kind has one example to copy.

| Kind            | Use it for                                                  | Example                                                                           | Runs                        |
| --------------- | ----------------------------------------------------------- | --------------------------------------------------------------------------------- | --------------------------- |
| **Scenario**    | A story with dates and several people                       | `Feature/Scenarios/YearlyHandoverTest.php`                                        | CI                          |
| **Random run**  | Many actions in any order, with rules that must always hold | `Feature/Simulations/ReservationSimulationTest.php`, `HandoverSimulationTest.php` | CI, short with a fixed seed |
| **Walkthrough** | What the people in a scenario see                           | `Browser/Walkthroughs/YearlyHandoverWalkthroughTest.php`                          | CI, main path only          |

- **Start a scenario as a plain-language table** of dates and expected results, and agree on it before writing code. Keep it as the comment at the top of the test.
- Act through the real routes and don't fake notifications. `ScenarioClock::advanceTo()` runs jobs from the real schedule at their real times.
- Put the people and records in `tests/Support/Scenarios/`, so the scenario and the walkthrough share them.
- **A walkthrough plays a guide page** in `docs/darbu-eigos/`, one `walkthroughStep()` per step. The page owns the step ids and `Feature/Docs/DocProcessContractTest.php` compares them, so change the page and the walkthrough together. The steps' pictures are the page's pictures.
- Mailing lists run against `FakeMailman`, which keeps the rosters in memory.
- In a random run, write the rules out again in the test. Calling the app's own calculator compares it with itself.
- Before trusting a new one, break the code it guards and check that it fails.
- If a rule turns out to be a deliberate compromise, record it in `.ai/rules/tolerated-data.md`.

```bash
# A longer random run; a failure prints its seed, step and recent actions
./vendor/bin/sail exec -e SIMULATION_SEED=7 -e SIMULATION_STEPS=600 laravel.test vendor/bin/pest --no-tia tests/Feature/Simulations/HandoverSimulationTest.php

# Walkthrough pictures, after `sail npx vp run build`: tests/Browser/Screenshots/docs/
./vendor/bin/sail exec -e DOCS_SCREENSHOTS=1 laravel.test vendor/bin/pest --no-tia tests/Browser/Walkthroughs
```

## Test Organization

```
tests/Feature/
├── Admin/          # MAIN: Comprehensive admin controller tests
│   ├── Calendar/   # AgendaItem, Calendar, Meeting, Vote controllers
│   ├── Content/    # Banner, Category, News, Page, Tag controllers
│   ├── Core/       # Dashboard controller
│   ├── Dashboard/  # One {Workspace}DashboardTest.php per workspace overview
│   ├── Forms/      # Form controller
│   ├── Management/ # Duty, Institution, StudyProgram, Tenant, User controllers
│   ├── Navigation/ # Navigation controller
│   ├── Permissions/# Permission, Role controllers
│   ├── Reservations/# Reservation, cart, Resource, ResourceCategory controllers
│   ├── System/     # Mail queue and system administration
│   └── Resources/  # Document, Files, SharePoint controllers
├── Api/Admin/      # Includes Atstovavimas, Comment, Institution, Meeting and Resource API controllers
├── Approvals/      # ApprovalService and ApprovalController (one describe per action)
├── Duties/         # Duty update action and shared assignment service
├── Tasks/          # Mirrors app/Tasks/ structure
│   ├── Handlers/   # {HandlerName}Test.php for each task handler
│   └── Subscribers/# {SubscriberName}Test.php for each subscriber
├── Notifications/  # Behavior-grouped notification tests
│   └── Subscribers/# {SubscriberName}Test.php (if complex)
├── Scenarios/      # Stories over time (see Simulations)
├── Simulations/    # Seeded random runs (see Simulations)
├── Auth/           # Authentication & Authorization
├── Forms/          # Dynamic Forms & Registration workflows
├── Public/         # Public-facing features
├── System/         # API, Permissions, Integration, Search
└── Other/          # Legacy tests (to be cleaned up)
```

### Test Naming Patterns

| Domain                | Pattern                                                | Example                                            |
| --------------------- | ------------------------------------------------------ | -------------------------------------------------- |
| **Admin controllers** | `{Controller}Test.php` in `Admin/{Area}/`              | `Admin/Content/PageControllerTest.php`             |
| **Task handlers**     | `{ClassName}Test.php` mirrors `app/Tasks/Handlers/`    | `Tasks/Handlers/PeriodicityGapTaskHandlerTest.php` |
| **Task subscribers**  | `{ClassName}Test.php` mirrors `app/Tasks/Subscribers/` | `Tasks/Subscribers/ApprovalTaskSubscriberTest.php` |
| **Notifications**     | Behavior-grouped: `{Behavior}Test.php`                 | `Notifications/NotificationFiringTest.php`         |
| **Helper traits**     | `{Domain}TestHelpers.php`                              | `Notifications/NotificationTestHelpers.php`        |

**Note**: Admin/ directory contains the current comprehensive controller tests following proper patterns. Tasks/ and Notifications/ mirror the `app/` structure. Other directories contain legacy or specialized tests that may need deprecation.

## Frontend Testing

**3-tier Vitest setup** optimized for daily development:

- **Unit Tests** (`*.test.ts`): Services, composables, utilities
- **Component Tests** (`*.component.test.ts`): Vue components with @vue/test-utils
- **Browser Tests** (`*.stories.ts`): Interactive testing via Storybook + Playwright

**Daily Commands**:

```bash
./vendor/bin/sail npx vp run test       # Unit + component tests only
./vendor/bin/sail npx vp test run    # Includes browser tests (requires Playwright)
./vendor/bin/sail npx vp run storybook  # Interactive component documentation
```

**File Organization**:

```
resources/js/
├── Search/<area>/__tests__/ServiceName.test.ts
├── Composables/__tests__/useComposable.test.ts
├── Utils/__tests__/UtilityName.test.ts
├── Components/<area>/__tests__/ComponentName.component.test.ts
├── Components/RichContent/Types/__tests__/registry.test.ts
├── Pages/Admin/__tests__/ContentCollectionPublishing.component.test.ts
└── Pages/Admin/Taxonomies/__tests__/IndexDomainTypes.component.test.ts
```

**Coverage Target**: 75% minimum (branches, functions, lines, statements)

**Key Principle**: Stay away from over-testing - focus on application-specific logic, not third-party library functionality.
