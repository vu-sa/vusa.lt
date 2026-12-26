# Storybook — AI Guidance

For full configuration and setup details, see [README.md](README.md) and [STORY_TEMPLATES.md](STORY_TEMPLATES.md). This file covers conventions to follow (and traps to avoid) when writing stories on Storybook 11.

## What Storybook is for here

Storybook is the **catalogue** for both VU SA surfaces (`vusa.lt` public and Mano VU SA admin): check here before building a component, and use the Surface/Theme/Viewport toolbars to verify rendered tokens in real Chromium.

## Which stories to write

**Required** for every component in `Patterns/`, `Shared/`, `Brand/` and `Public/Base/`, every form, and every page with its own layout. Not for thin Create/Edit wrappers around a form that has stories, or parts only ever seen inside one parent.

**Add a story when** the layout, the available actions or the interaction differ. When only a value differs, offer a control. When it guards contrast, overflow or one odd state, add it and tag it `variant`.

Start from this set and skip what doesn't apply: `Default`, `Empty`, `Loading`, `Error`, `Reader`, `LongContent`, `Phone`, `DarkCheck`. A phone or dark story of another state is `<State>Phone` or `<State>DarkCheck`.

**Describe it** in the JSDoc above the meta: what it is, when to use it, what to use instead. `ui/dialog/Dialog.stories.ts` is the model.

`resources/js/mocks/__tests__/storyConventions.test.ts` checks the sidebar entry, the limits, the description, `component:`, dark names and the required parts. Its exception lists may only get shorter.

## Story or Vitest spec

| What you check | Where |
|---|---|
| Emitted events, payloads, permissions, sorting, calculations | Vitest spec |
| Focus, keyboard, overlays, scroll, dragging, layout, contrast | Story with `play` |
| How it looks | Story without `play` |

- Pair by behaviour, not by file: a story doesn't call for a spec, nor a spec for a story. Never assert the same thing in both.
- When a component has both, they import one fixtures module; neither rebuilds the other's data.
- No `composeStories`: plays already run in Chromium, and jsdom would only repeat them with less.

## Sidebar

`.storybook/taxonomy.ts` lists every root, group and entry in order, with each group's icon; `main.ts`, `manager.ts` and the convention test read it. **A new story file adds its entry there.**

| Root | Surface pin (`globals`) | What belongs here |
|---|---|---|
| `Shared/` | *(none)* | Parts both surfaces use |
| `Admin UI/` | `{ surface: 'admin' }` | What admin pages are built from |
| `Admin/` | `{ surface: 'admin' }` | One group per subject: list, record, forms, parts, in that order |
| `Public/` | `{ surface: 'public' }` | The same for `vusa.lt`, with its own building blocks first |

- Titles are `<root>/<group>/<entry>` in sentence case. Entries ending in `list` or `form` get that icon. At most 12 entries per group and 12 visible stories per file; split a group by subject, never with a third level.
- `Admin/Processes` holds work that crosses people or pages, one collection per process: it composes the real pages from their own stories (`meta.input.render`) with one shared fixture and the `@/mocks/processStep` strip, main path only.
- Statistics stories use `@/mocks/statisticsFixtures`.
- The Surface select shows on `Shared/` stories only, so pin the surface in every other meta. A single story may override it to show the other surface (`SeasonalOnPublicPages`, RuledGrid's admin story).

The decorator in `.storybook/preview.ts` stamps `data-surface` and `.dark` on the preview iframe's `<html>`, mirroring `app.blade.php` and production CSS. Colours must come from semantic tokens (`bg-card`, `text-muted-foreground`, `border-border`, `text-brand`), never hardcoded hues like `bg-white dark:bg-zinc-900`.

The two `Design tokens` entries are read from the CSS, so a new token appears by itself; give a new group its purpose line in `Shared/DesignTokens.vue`.

**`--brand`, not `--accent`.** `--accent` is shadcn's hover/muted surface. The VU SA brand colour (red on light, amber on dark) is `--brand` / `--brand-fill` / `--brand-foreground` (`text-brand`, `bg-brand-fill`).

## Story format (Storybook 11 CSF Factories)

Use **CSF 4 Factories** (`preview.meta` and `meta.story`) via `#storybook/preview`:

```typescript
import preview from '#storybook/preview';

import ComponentName from './ComponentName.vue'; // <!-- ref-ignore -->

/** One-to-two sentence JSDoc shown at the top of the Docs page. */
const meta = preview.meta({
  title: 'Admin UI/Overlays/Component name', // <!-- ref-ignore -->
  component: ComponentName,
  globals: { surface: 'admin' },
  args: { title: 'Example' },
});

export default meta;

export const Default = meta.story();
```

Rules for Docs and Controls:

- **`autodocs` is enabled globally** in `.storybook/preview.ts` (`docs.toc` and `docs.codePanel` are on). Docs previews share one `<html>`, so full-screen page harnesses (`recordPageMeta`, `ShowSeasonTree`) and stories that write state to it (Turtle loader) opt out with `tags: ['!autodocs']`.
- **Set `component:`** whenever the story shows a Vue component (token sheets and Blade markup have none), and `subcomponents:` for multi-part groups, so Storybook 11's server-side `vue-component-meta` docgen generates accurate Props, Events, and Slots tables.
- **Bind `args` instead of hardcoding `render: () => ...`.** Prefer default rendering (no `render` needed) or `render: args => ({ ... })` with layout wrappers in `decorators` so Controls update the story live.
- **The winter background is a toolbar switch** (`background` global: `plain`, `winter`, `snow`, `rain`) on every admin story, drawn by `resources/js/mocks/WinterBackdrop.ts`. Don't add it to a story; pin `globals: { background: 'plain' }` where a story draws its own sky.
- **Narrow the controls with `parameters.controls.include`** to what a person would turn: selects or radios for variants, booleans for switches, text for labels. Callbacks, icons and raw data stay out. A story that keeps its own copy of an arg needs `useArgs`, as in `SegmentedToggle.stories.ts`, or its control does nothing.
- **Tag secondary stories `tags: ['variant']`**, written out in the story itself: the sidebar index doesn't see tags that come from a spread. They leave the sidebar until the filter menu turns them on, and CI still runs them.
- **Don't duplicate stories just for dark mode.** Humans switch dark mode via the Theme toolbar. If a story needs an automated dark-mode axe contrast check in `npm run test:storybook`, tag it `tags: ['dark-check']` (hidden from sidebar and Docs, still executed by Vitest).
- **Tag seasonal stories `tags: ['seasonal']`.** `.storybook/main.ts` excludes `seasonal` from the default sidebar filter so Advent stories stay tested and one click away without crowding daily work.
- **Use the project viewports** (`phone`, `tablet`, `laptop`, `desktop` — 390 / 820 / 1180 / 1440px): `globals: { viewport: { value: 'phone', isRotated: false } }`, never the deprecated `parameters.viewport.defaultViewport`. For a phone story spread `...phoneStory` from `@/mocks/phoneStory`: Docs pages ignore the viewport, so it renders there in a phone-wide iframe.

## Dialogs, sheets and forms

- **Overlays stay closed on Docs pages.** Spread `...overlayStory(Component, 'Button label')` from `@/mocks/overlayStory` for a trigger and an opener. Framed Docs stories (`inline: false`) run their play, so return at the start with `inDocsFrame()` before opening, scrolling, focusing, or asserting overlay state. For markup without an `open` model, wrap it in `OverlayTrigger` with `play: openOverlay`. Never set `open: true` in `args`.
- **Every form has a story beside its component**, titled `Admin/<Subject>/<Name> form`, with `Create` and `Edit` where both exist.
- Spread `...pageForm()` (full page, framed on Docs because two copies share field ids) or `...sheetForm()` from `@/mocks/formStory`. `pageForm()` also puts a `FormPage`'s bar in the real `ShellTopBar`, fixed at the top as in the app. Both add page props, providers and an empty API; pass `{ pageProps, apiData }` to change them.
- Stories with different `apiRoutes` need frames (`docs: { story: { inline: false, height } }`): inline ones share one `fetch`, so the last story mounted answers for all. `ContentAnalyticsCard.stories.ts` does this.
- Docs pages with framed stories are widened, and a `pageForm()` frame is laid out at 1152px or more and scaled down to fit (`desktopFrame`), so asides stay beside the form without sideways scrolling.
- Take units, types, people and tags from `@/mocks/formFixtures`.

## Whole pages

- Spread `...publicPage()` (`@/mocks/publicPageStory`) or `...adminPage({ routeName })` (`@/mocks/adminPageStory`): the real `PublicLayout` or `AdminLayout`, page props, answered requests and framed Docs. `publicStage()` gives a public part the same without the layout; frame its Docs stories when their props or requests differ. `publicPage({ path, otherLangURL })` sets where the page stands.
- Render with `renderPage(Page, { props, apiRoutes })` from `@/mocks/renderPage` and one `state` arg, so a control switches between results, loading and empty. `NewsArchive.stories.ts` is the reference.
- `publicSearchRoutes({ public_news: [...] })` answers the public search with filters, facets, highlights and pages; `'pending'` and `'failed'` give the other states. `multiSearchRoutes()` does it for admin.
- Story parameters: `pageProps`, `apiRoutes`, `pageUrl`, `inertia: { deferred, infiniteScroll }` for loading states, and on public pages `tenant` and `consentUndecided`.
- Take prop shapes from the controller, never from a test's mock. Dates that must stay upcoming or overdue are relative to now (`at()` in `Pages/Admin/recordPageFixtures.ts`).

## Accessibility

`.storybook/preview.ts` sets `a11y.test: 'error'`, so an accessibility violation fails any story. Fix the component; never set `'todo'` or `'off'` on a story.

- Where axe is wrong, switch off that one rule on that story and say why, as `RecordActionMenu.stories.ts` does for an open menu.
- Dim inactive content with colour (`ROW_MUTED_CLASS`), not `opacity`, which takes muted text below 4.5:1.
- A button whose visible content is not its name (avatars, a count) takes an `sr-only` span, not an `aria-label`, which must repeat all visible text.

## Language

The Language toolbar (`locale` global, `lt` by default) switches the interface; sample content stays Lithuanian. `mocks/storyLocale.ts` holds it, and `app.locale`, `getActiveLanguage()` and `<html lang>` follow. A change mounts the story again, because many components translate once in `setup`.

- Don't set `app.locale` in a story, and pass `publicPageProps` itself to `withPageProps`, not its result.
- Write plays against Lithuanian copy. To check English, pin `globals: { locale: 'en' }`, as `HeaderInEnglish` in `Chrome.stories.ts` does.

## Mocks

Mocks live in `resources/js/mocks/` — **not** in `.storybook/mocks/`: <!-- ref-ignore -->

- `inertia.storybook.ts` — `usePage`, `router`, `useForm`, `useHttp` (uses `fn()` from `storybook/test` so it works in both `storybook dev` and `test:storybook`)
- `withPageProps.ts` — `withPageProps(props)` decorator for per-story `$page.props` overrides across Canvas, Docs, and Vitest
- `emptyApi.ts` — `stubApi(data?)` answers every `fetch`, with an empty list by default
- `i18n.ts` — `trans`, `transChoice`, `$t`, `getActiveLanguage`, `loadLanguageAsync`, `i18nVue` (real translations from the generated `lang/php_{admin,public}_{lt,en}.json`, in the language the toolbar picks). A key with no translation shows as itself, as on the site. Export anything new a component imports from `laravel-vue-i18n` here, or its story fails to resolve
- `route.ts` — `route()` returning predictable mock URLs; `setCurrentRoute()` names the page a story stands on
- `liveRecord.ts` — `liveRecordStage()` plays the server and a colleague's edits for a page with live props; `LiveMeeting.stories.ts` is the reference
- `echo.ts` — replaces `@/echo`, so no story opens the websocket

`.storybook/main.ts` and `vitest.config.ts` both alias `@inertiajs/vue3` → `resources/js/mocks/inertia.storybook.ts` and `laravel-vue-i18n` → `resources/js/mocks/i18n.ts`. The i18n alias is what renders real copy: `import { trans as $t }` shadows the global `$t`, so without it stories show raw keys. Use `decorators: [withPageProps({ ... })]` for page props; the mock is shared, so on a Docs page the last rendered story's props win.

**Always import the full filename**: `@/mocks/inertia.storybook`, never `@/mocks/inertia`. <!-- ref-ignore -->

## Common gotchas

- **Checkbox**: see `.ai/rules/frontend.md`.
- **Top-level `await` in components**: stalls the story. Accept data as a prop with a fallback fetch in `onMounted`.
- **Static indexer fields**: declare `title` and `tags` literally in the factory annotations. A helper spread can supply a runtime `play`, while the indexer needs an explicit annotation to infer the `play-fn` tag.
- **Browser tests not running**: install Playwright browsers inside the Sail container once with `./dev/storybook-setup.sh`.

## Running

```bash
./vendor/bin/sail npm run storybook        # interactive UI (http://localhost:6006)
./vendor/bin/sail npm run storybook:build  # verify production build + docgen
./vendor/bin/sail npm run test:storybook -- --run  # Chromium browser + a11y tests
```

CI's `storybook-tests` job runs the last command and must pass. `js-tests` excludes the storybook project, so run it locally after changing stories. CI does not run `storybook:build`.
