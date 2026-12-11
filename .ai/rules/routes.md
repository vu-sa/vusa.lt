---
paths:
  - 'routes/api.php'
  - 'routes/admin.php'
  - 'routes/web.php'
  - 'bootstrap/app.php'
---

# Routes

## Route surfaces
`routes/web.php` serves public pages, and `bootstrap/app.php` mounts `routes/admin.php` under `/mano` with `web` and `auth` middleware. Admin page names omit an `admin.` prefix, as in `route('studyPrograms.index')`.
`routes/api.php` serves the public API at `/api/v1/*` without login and the admin API at `/api/v1/admin/*` with session authentication.

## File manager routes carry their own rate limiter
The files routes group uses `->middleware('throttle:fileManager')->withoutMiddleware('throttle:admin')`. Without the `withoutMiddleware` call the shared admin limiter still applies underneath and the file manager 429s again (one thumbnail request per visible image). New file-manager endpoints must go inside this group; the limiter itself is defined in AppServiceProvider::configureRateLimiting().

## Admin API throttles after `auth`
The `/api/v1/admin` group uses `throttle:admin` after `web`/`auth` and drops `throttle:api`. `bootstrap/app.php` replaces the middleware priority list, so the `api` group's throttle runs before the session starts and only ever sees an anonymous request keyed by IP — every admin behind one NAT then shares 60/min and dashboards 429.

## Admin resource route names must not collide with public route names
Route name collisions (e.g. two routes both named `calendar.show`) only surface as an error during `route:cache` — which normally runs at deploy time (`artisan optimize`), not in local dev or `artisan test`. A collision can sit unnoticed until it breaks a staging/production deployment.

When adding a public route whose name would collide with an existing `Route::resource()` action name in admin.php (or vice versa):
- If the admin resource's `show`/other action route name isn't actually used anywhere (grep for `route('name'` and `route("name"` across app/, resources/js/, tests/), override just that name: `Route::resource(...)->names(['show' => 'calendar.view'])`.
- If the public route is the one that should keep the natural name, prefix the public route instead, matching the existing `publicMeetings.show` (vs admin `meetings.show`) precedent.
- Before merging any new route name, sanity check with `vendor/bin/sail artisan route:cache` locally — it fails fast on duplicate names instead of waiting for deploy.

## Trash routes come from `Route::softDeletes()`
A controller using `HandlesSoftDeletes` gets its restore (PATCH) and force-delete (DELETE) routes from `Route::softDeletes('news', NewsController::class)`, macro in `AppServiceProvider`. Pass the binding name as the third argument when it isn't the singular of the URI (`'type'` for `dutyTypes`). The macro adds `->withTrashed()`; without it the trashed record 404s. `tests/Feature/System/SoftDeleteRoutesConventionTest.php` fails for a controller with no such routes.
