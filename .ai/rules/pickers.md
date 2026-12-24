---
paths:
  - 'resources/js/Components/AdminForms/**'
  - 'resources/js/Components/RichContent/**'
  - 'resources/js/Components/Pickers/**'
  - 'resources/js/Components/Search/**'
  - 'resources/js/Components/ui/single-select/**'
  - 'resources/js/Pages/Admin/**'
  - 'resources/js/Components/ui/native-select/**'
  - 'resources/js/Components/ui/date-picker/**'
  - 'resources/js/Components/ui/time-picker/**'
  - 'resources/js/Components/ui/picker-field/**'
---

# Pickers

## Which picker to reach for (NativeSelect vs FormSegmentedControl vs SingleSelect vs CollectionSelectDialog)
Pick by option count, plain-text vs rich formatting, and whether records are search-indexed:

1. **`FormSegmentedControl` / Radio buttons** (`resources/js/Components/Patterns/FormSegmentedControl.vue`): 2–5 mutually exclusive options on form canvases (e.g. course semester, tenant type, contacts grouping, columns). Clean hairline border with brand-filled active segment.

2. **`NativeSelect`** (`resources/js/Components/ui/native-select/NativeSelect.vue`) or **`TenantSelectField`** (`resources/js/Components/AdminForms/TenantSelectField.vue`): 6–16 plain-text options, or small lookups/FKs (e.g. event type, review course, tenants list, degree type, table row quick-assigns).
   - Renders an accessible, native `<select>` with custom hairline styling, 44px coarse touch target, and Lucide `ChevronDown`.
   - Binds directly to scalar values (`string | number | null | undefined`) — no object bridging, no `__none__` sentinels for nullable fields. A selectable placeholder emits `''` by default, or `null` with `:placeholder-value="null"`.
   - Supports leading resting icons via `:icon` prop (e.g. `NotificationTypeRow.vue`), while keeping native OS selection menus fast and clean.
   - For tenant FK pickers across admin forms, use `<TenantSelectField v-model="form.tenant_id" />`.

3. **`SingleSelect`** (`resources/js/Components/ui/single-select/SingleSelect.vue`): 17+ options, non-indexed lookups requiring in-place fuzzy searching and virtualization (e.g. large parent navigation tree, multi-tenant global lists).
   - Combobox operating on **whole objects**: `v-model` emits the selected item (or `null`), with `label-field`/`value-field` props. Callers bridge object ↔ scalar via `computed({get,set})`.
   - Use only when the list exceeds 16 options or specifically benefits from instant typing/filtering.

4. **Rich options with descriptions / layout previews**: `VisualOptionSelect` (or shadcn `<Select>` where options inside the dropdown popup require descriptions, rich multi-line content, or complex sub-elements).

5. **`CollectionSelectDialog` / `MultiCollectionSelectDialog`** (`resources/js/Components/Pickers/`): Multi- or single-record selection backed by Typesense/Scout search across full search-indexed collections (news, pages, institutions, calendar events). Import the dialogs, `normalizeHit()` and `NormalizedSearchHit` from `@/Components/Pickers` in entity components. `Components/Search` composes entity previews in its registry.

A `variant="field"` trigger that opens a search dialog ends in `ChevronsUpDown`; dropdowns and popovers keep `ChevronDown`, so the two are told apart before clicking.

Small, non-searchable lookup lists (e.g. `EventType`, ~7 rows total, no `tenant_id`) are either shared via `HandleInertiaRequests::shareOnce()` on admin routes (e.g. `eventTypes`, returning `[]` outside admin and read with `usePage().props.eventTypes`), or passed directly as page-specific props from whichever controller needs them (such as public calendar filters' `allEventTypes`). `EventType::name` is Spatie-translatable: the shared `eventTypes` catalog and public filter props serialize to current-locale **strings**, whereas the admin event-type management page (and its API endpoint) sends full translation maps via `toFullArray()`.

For multi-tagging and topic assignment, use `TagMultiSelect.vue` with polymorphic `taggables`.

Institution and duty types are a `parent_id` tree, so every type picker uses `Components/AdminForms/TypeTree`: `TypeTreeSelect` (native and indented up to 16 options, searchable `SingleSelect` with the parent path above), `TypeTreeMultiSelect`, `TypeTreeChecklist`. They bind ids, not objects; send `parent_id` with the options. `exclude` drops a subtree (parent pickers), `omit` hides single types and keeps their children.

## Pickers: native where the OS is better, one picker per data kind
Extends the picker rules above.
- Dates, times and ranges use the shared pickers: `DatePicker`, `DateTimePicker` (one moment: publish time, reservation start), `TimePicker` and `DateRangePicker`. All wear `ui/picker-field`'s `PickerField` (icon left, clear right, picker below; a click anywhere opens it, and typing goes on in the field), so change the look there, never in one picker. The `vue/no-restricted-static-attribute` lint blocks `type="date"` and `type="time"`.
- On desktop a value is typed or picked from the icon (`Alt+↓`); a range is only picked. On coarse pointers (`useCoarsePointer`) a day and a time use the phone's own picker, and a moment opens the calendar with a native time below. Calendars start on Monday (the `ui/calendar` and `ui/range-calendar` default) and share `CalendarNav`.
- `DatePicker` emits noon UTC; `toIsoDay()` turns it into `YYYY-MM-DD`. `parseTimeValue()` / `formatTimeValue()` bridge `HH:MM` strings.
- Meeting dates near today offer preset chips first (Šiandien · Vakar · Kita data…), as in the ActionWindow `MeetingWhenScreen`. Reservation periods do not.
- Several of many → `MultiSelect` chips; tags → `TagMultiSelect`.
- One picker per data kind, so never a second date picker. The trigger shows readable text plus context, never an id. Optional fields get "Išvalyti". Lithuanian locale: Monday first, 24h.
- No dialog inside a dialog: on mobile, a picker opened from a sheet replaces the sheet's content, with a back action.

## One search-hit presentation, contextual shells
Search hits render `SearchHitRow` from a `NormalizedSearchHit`; do not hand-roll result rows.
Use `SearchResultList` for dialogs and `CommandItem` for the palette.
Use `InlineSearchField` for inline pickers in sheets/forms, with `UserSearchField` for people from the users API.
Keep ActionWindow cards contextual, sharing matches through `useSearchHitMatches`.
