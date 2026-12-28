# Tests — AI Guidance

For test commands, environment setup, the directory tree, and authorization-status-code rules (403 vs 302), see [README.md](README.md). This file documents the patterns to use when writing new tests.

## Frameworks

- **PHP**: Pest 5 + Laravel Sail. SQLite in-memory. Scout's search engine is nulled by default (see Test performance patterns below) — call `usesTypesense()` when a test needs the real thing.
- **JavaScript**: Vitest + `@vue/test-utils`. Mocks live in `resources/js/mocks/`:
  - `inertia.mock.ts` — `usePage`, `router`, `useForm`
  - `i18n.ts` — `trans`, `wTrans`, `$t` (uses real generated translations)
  - `route.ts` — `route()` (predictable mock URLs)
- Component tests live in `resources/js/Components/**/__tests__/`, composable tests in `resources/js/Composables/__tests__/`, search service tests in `resources/js/Search/<area>/__tests__/`.
- **Real browser tests** (Playwright via `pestphp/pest-plugin-browser`) live in `tests/Browser/` — run explicitly with `vendor/bin/sail pest tests/Browser --parallel` after `sail npx vp run build` (not part of the default suite). Read `.ai/rules/browser.md` and [Browser/README.md](Browser/README.md) before writing one, especially the subdomain-routing/SmartLink gotcha and the `visitPublicSubdomain()` helper.

For behaviour over time or across features (handovers, long reservation histories), copy a scenario, random run or walkthrough: [README.md](README.md#simulations).

## Controller test pattern

**Always** put new admin controller tests under `tests/Feature/Admin/{Area}/`. Don't add to legacy `Other/` etc.

**Golden standard**: [`tests/Feature/Admin/Content/PageControllerTest.php`](Feature/Admin/Content/PageControllerTest.php). A current authorization-focused example is `Admin/Content/NewsControllerTest.php`.

```php
<?php
use App\Models\{ModelName, Tenant, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->tenant = Tenant::query()->inRandomOrder()->first();
    $this->user   = makeUser($this->tenant);
    $this->admin  = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $this->model  = ModelName::factory()->for($this->tenant)->create();
});

describe('unauthorized access', function () {
    test('cannot access index', fn () => asUser($this->user)
        ->get(route('route.index'))->assertStatus(403));
});

describe('authorized access', function () {
    test('can access index', function () {
        asUser($this->admin)->get(route('route.index'))->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Path/IndexComponent')
                ->has('data')
            );
    });
});

describe('tenant isolation', function () { /* cross-tenant access tests */ });
```

Every controller test file should cover **unauthorized access**, **authorized access**, and **tenant isolation**.

## Helpers

- `makeUser($tenant)` — plain user attached to a tenant.
- `makeTenantUserWithRole($role, $tenant)` — pick a role aligned with the feature: `ResponsibilitySeeder::UNIT_COMMUNICATION` for content/duties, `ResponsibilitySeeder::RESERVATIONS` for resources, etc. When no seeded responsibility holds a permission, create a small one with only that permission. Use `config('permission.super_admin_role_name')` only when comprehensive coverage is needed.
- `asUser($user)` — direct request, no Inertia headers (expect **403** for forbidden).
- `asUserWithInertia($user)` — Inertia-style request (expect **302** redirect with flash for forbidden).

Custom Pest expectations:

```php
// Translatable models (Spatie HasTranslations)
expect($model)->toHaveTranslations('name');          // array with lt + en keys
expect($model)->toHaveTranslations('name', ['lt']);  // only the locales you pass
expect($model)->toHaveTranslation('name', 'lt');     // a specific locale is a non-empty string
```

## Factories

Always use factories. For translatable fields, supply both locales. Factories with throwaway
translatable values can use the `HasTranslatableFactory` concern instead of array literals:

```php
use Database\Factories\Concerns\HasTranslatableFactory;

class CategoryFactory extends Factory
{
    use HasTranslatableFactory;

    public function definition(): array
    {
        return [
            'name'        => $this->translatable('Lietuviškas', 'English'), // explicit per locale
            'description' => $this->translatable(),                          // faked lt + en sentences
        ];
    }
}
```

Plain array literals remain fine when the content is fixed for an assertion:

```php
News::factory()->create([
    'title'   => ['lt' => 'Lietuviškas', 'en' => 'English'],
    'content' => ['lt' => '…', 'en' => '…'],
]);
```

To validate translatable input in Form Requests, use the `App\Rules\TranslatableField` rule
(`new TranslatableField(['lt'])` for "at least one locale", `requireAll: true` for "all locales").

For pivots, factories live in `database/factories/Pivots/` with namespace `Database\Factories\Pivots\…`.

## Domain logic — Tasks & Notifications

Test directory mirrors `app/`:

| App location | Test location |
|---|---|
| `app/Tasks/Handlers/{Name}.php` | `tests/Feature/Tasks/Handlers/{Name}Test.php` |
| `app/Tasks/Subscribers/{Name}.php` | `tests/Feature/Tasks/Subscribers/{Name}Test.php` |
| `app/Notifications/{Name}.php` | Group by behavior: `tests/Feature/Notifications/{Behavior}Test.php` |
| `app/Notifications/Subscribers/{Name}.php` | `tests/Feature/Notifications/Subscribers/{Name}Test.php` |

Shared traits: `tests/Feature/{Domain}/{Domain}TestHelpers.php` (e.g. `MeetingTaskTestHelpers`, `NotificationTestHelpers`).

Task handler skeleton:

```php
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    Notification::fake();
    config(['queue.default' => 'sync']);
});
```

## JavaScript patterns

See [resources/js/CLAUDE.md](../resources/js/CLAUDE.md) and `.ai/rules/js.md`.

## Do's and don'ts

**Do** mirror the `app/` structure for domain tests and cover the security cases first.

**Don't** test framework behaviour, mix `assertStatus(403)` with `assertRedirect()`, or use `followRedirects()` when expecting a business-logic failure. Don't delete tests without approval.

## Running backend tests

Anything wider than a single file runs with `--parallel`. The full suite (~5,900 tests) takes ~50s
on 16 processes and several times that serially, so a serial full run is a mistake, not a preference.

| Scope | Command |
|---|---|
| Full suite | `vendor/bin/sail artisan test --parallel --compact` |
| One directory | `vendor/bin/sail artisan test --parallel --compact tests/Feature` |
| Several files | `vendor/bin/sail artisan test --parallel --compact --filter="AaaTest\|BbbTest"` |
| One file | `vendor/bin/sail artisan test --compact path/to/OneTest.php` (worker startup outweighs the win) |

**`--parallel` takes exactly one path.** Passing two files or directories fails with
`Too many arguments, expected arguments "path"` — that is paratest's signature, not Pest's. When it
happens, narrow to a single common path or switch to `--filter`; do **not** fall back to a serial
full run.

If a parallel run fails, re-run that one file serially before treating the failure as real —
cross-process Typesense contention is possible.

### Test Impact Analysis (TIA)

`sail artisan test` reruns only tests affected by your changes and replays cached results for the
rest — enabled by default for local/Sail runs via `pest()->tia()->locally()` in `tests/Pest.php`,
so a full run is nearly as cheap as a filtered one and actually verifies impact beyond what you
thought to name.

| Context | Behaviour |
|---|---|
| Local / Sail | TIA on, recording its own local graph. |
| CI (pull requests and `main`) | **Full run**, `--ci --shard=N/4`. `--ci` switches `locally()` TIA off. |

| Command | When |
|---|---|
| `sail artisan test --parallel` | Default. TIA reruns affected tests, replays the rest. |
| `sail bin pest --parallel --no-tia` | Full run, no replay — when you distrust the graph. |
| `sail bin pest --parallel --tia --fresh` | Discard the graph and re-record (after a large refactor). |

The escape hatches are Pest options. `artisan test` accepts them only *before* `--parallel`; after it,
ParaTest rejects them (`The "--no-tia" option does not exist`). `sail bin pest` takes any order.

Use `--filter=testName` when iterating on one failing test, not as the default.

## Test performance patterns

**No real `sleep()`/`usleep()` in code paths tests invoke.** Space out dispatched jobs with `->delay()` (`SyncStaleDocumentsJob`), or take the sleep as a constructor parameter. A test that holds a cache lock until the code under test times out calls `Sleep::fake(syncWithCarbon: true)` first, since `Lock::block()` really waits.

**No network in a full-page render.** `TestingServiceProvider` swaps `@googlefonts` for a plain `<link>`. When a test is unexpectedly slow, look for `curl_exec` in an Xdebug trace first.

**Search indexing is nulled by default; opt in with `usesTypesense()`.** ~14 models hardcode the Typesense engine, so `SCOUT_DRIVER=database` never applies to them, and `TestingServiceProvider` gives every test Scout's `NullEngine`. Call `usesTypesense()` in `beforeEach()` only when the test asserts on search results or index state. It needs a real Typesense (Sail and CI provide one) and isolates collections by prefix per process.

**Clearing leftovers**: `sail artisan typesense:prune-test-collections` drops every `testing_*` / `test_*` collection (`--dry-run` to preview), needed after a run with fewer processes than the last. `sail artisan search:reindex` refreshes the real collections; `--fresh` recreates them.

**`RefreshDatabase` already caches migrations** per process. Don't build "seed once" abstractions or clean tables by hand. Model *events*, not SQL, are what make fixtures slow, so profile the PHP first.

**Use the smallest fixture that exercises the branch.** Reuse a seeded tenant (`Tenant::query()->first()`; `TestSeeder` inserts all 16) instead of creating one, create the fewest users the assertion needs, and never `->count(N)` past the smallest N that matters.
