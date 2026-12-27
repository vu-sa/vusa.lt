---
paths:
  - 'resources/js/**/Public/**'
---

# Public

## Public component tier
Public primitives live in `Components/Public/Base/`, parallel to admin's `Patterns/`; the import boundaries are linted. Anything that calls `route()` or references `App.Entities.*` goes in `Public/<area>/`. Every `Base/` primitive has a story covering its variants (`storyConventions.test.ts`).

## Public overrides of shadcn ui/ variants need explicit dark:
A `dark:` class inside a shared `ui/` primitive beats an unprefixed override from a public consumer. Repeat a colour override under `dark:`, or it silently reverts in dark mode.

## Public chrome shares one measure and one hover-bleed idiom
- The header, `SecondMenu` and every `SectionBand` share `max-w-7xl px-5 sm:px-6 lg:px-8`. A new band uses the same.
- A full-width list row bleeds its hover fill with `-mx-<n> px-<n>`, `n` smaller than the section's padding, never plain padding. `HairlineRow` already does this when it has an `href`; don't add `px-*`.
- A public event in a list is `Calendar/EventRow` inside a `HairlineList`, and every public day/month plate is `Brand/DatePlate`.

## Sizing and hover traps
- An `<a>` around an image takes `inline-flex items-center`; inline, its box follows the line height and stands taller than the image.
- An `<img>`'s `width`/`height` attributes match the asset's aspect ratio, or it stretches once only one CSS dimension is set.
- `ui/button` squares any descendant `<svg>` without a `size-*` class. A non-square one needs `!w-<n> !h-<n>`, as `LocaleFlag`.
- Reka `Popover` has no hover trigger. Control `:open`, add `mouseenter`/`mouseleave` with a ~150ms close delay to *both* the trigger and `PopoverContent`, and mirror them with focus events. Precedent: `PadalinysSelector.vue`.

## Ink scrim on photo cards stays strong past mid-height
Use the hero's vertical layer, `from-ink via-ink/70 to-transparent` (`HeroCarouselDisplay.vue`). A weaker gradient looks right in code and vanishes on real photos, so check a screenshot over a photo.

## Use public controls and tokens
Actions use shared `ui/button` and `ui/control` variants, brand for the primary and outline for secondary ones. Toggles use `Public/Base/CheckControl`, since `ui/switch` keeps a pill shape. Verify both themes.

## Structure
- One page `h1` and one `main`, consecutive heading levels, and a localized name for each navigation landmark.
- Native lists for repeated items, `dl` for label–value details, `time datetime` for dates.
- Empty alt text for images inside a link that already contains the title. Expose pressed filter state and announce changing result totals.
