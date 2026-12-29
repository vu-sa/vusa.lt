---
paths:
  - 'resources/css/components/turtle-loader.css'
  - 'resources/views/turtle-loader.blade.php'
  - 'resources/js/admin.ts'
  - 'resources/js/public.ts'
  - 'resources/views/app.blade.php'
---

# Page loader

## Page-transition loader hangs off Inertia's `nprogress-busy` class
The corner spinner is our own turtle (resources/views/turtle-loader.blade.php + resources/css/components/turtle-loader.css), not NProgress's — `showSpinner: false` in admin.ts and public.ts drops the default one.

It has no JavaScript. Inertia's progress component adds `nprogress-busy` to `<html>` after its 250 ms delay and removes it when the bar finishes; that class is the only show/hide signal. If a future Inertia release renames it, the turtle silently never appears — check `progress-component.ts` in `@inertiajs/core`.

The markup lives in app.blade.php outside the Inertia root so it survives page swaps and reaches every surface (admin, public, auth, errors). The turtle is a pond slider (raštuotasis vėžlys: red ear patch, yellow stripes, brown shell) in the same colours every season, from the `--turtle-*` tokens in turtle-loader.css. In admin the loader and `Patterns/TurtleMascot.vue` (the empty-state turtle) share one palette there, mixed towards the muted text; keep the two drawings alike. The admin loader is centred in the shell's first row, so a change to that row's height goes into turtle-loader.css too. turtle-loader.css also re-points `#nprogress .bar` at `--brand`, because the `color` passed to `setupProgress` is baked in at boot and cannot follow a theme toggle.

## In season the turtle wears a hat
During an active season `app.blade.php` puts `data-season-loader` on `<html>` on every surface (public included), unless the signed-in user switched seasonal decorations off. Under it, turtle-loader.css shows the `turtle-loader__hat` group and changes nothing else. Still no JavaScript.
