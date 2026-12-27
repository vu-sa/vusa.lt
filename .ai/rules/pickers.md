---
paths:
  - 'resources/js/Components/AdminForms/**'
  - 'resources/js/Components/Pickers/**'
  - 'resources/js/Components/Search/**'
  - 'resources/js/Components/ui/single-select/**'
  - 'resources/js/Components/ui/native-select/**'
  - 'resources/js/Components/ui/date-picker/**'
  - 'resources/js/Components/ui/time-picker/**'
  - 'resources/js/Components/ui/picker-field/**'
---

# Pickers

## Which picker to reach for
Pick by option count, plain or rich options, and whether the records are search-indexed:

| Choice | Use |
|---|---|
| 2–5 exclusive options on a form | `Patterns/FormSegmentedControl` or radio buttons |
| 6–16 plain-text options, small lookups | `ui/native-select/NativeSelect`; for a tenant, `AdminForms/TenantSelectField` |
| 17+ options, not indexed | `ui/single-select/SingleSelect` |
| Options that need descriptions or previews | `VisualOptionSelect`, or shadcn `<Select>` |
| Indexed records (news, pages, institutions, events) | `CollectionSelectDialog` / `MultiCollectionSelectDialog` from `@/Components/Pickers` |
| Several of many | `MultiSelect` chips; tags use `TagMultiSelect` |
| Institution and duty types (a tree) | `AdminForms/TypeTree`: `TypeTreeSelect`, `TypeTreeMultiSelect`, `TypeTreeChecklist` |

- `NativeSelect` binds scalars, with no `__none__` sentinel. A selectable placeholder emits `''`, or `null` with `:placeholder-value="null"`.
- `SingleSelect` emits the **whole object** or `null`; bridge to a scalar with `computed({get,set})`.
- Type trees bind ids; send `parent_id` with the options. `exclude` drops a subtree (parent pickers), `omit` hides single types and keeps their children.
- A trigger that opens a search dialog ends in `ChevronsUpDown`; dropdowns and popovers keep `ChevronDown`.
- Small lookup lists (`eventTypes`) are shared with `HandleInertiaRequests::shareOnce()` on admin routes or passed as a page prop. They carry current-locale strings; only the management page gets full translation maps.

## Dates and times: one picker per data kind, native where the OS is better
- Use `DatePicker`, `DateTimePicker` (one moment), `TimePicker` and `DateRangePicker`, never a second date picker (native inputs are linted). All wear `ui/picker-field`'s `PickerField`, so change the look there.
- On desktop a value is typed or picked from the icon (`Alt+↓`); a range is only picked. On coarse pointers a day and a time use the phone's own picker, and a moment opens the calendar with a native time below. Calendars start on Monday and share `CalendarNav`; times are 24h.
- `DatePicker` emits noon UTC; `toIsoDay()` turns it into `YYYY-MM-DD`. `parseTimeValue()` / `formatTimeValue()` bridge `HH:MM` strings.
- Meeting dates near today offer preset chips first (Šiandien · Vakar · Kita data…), as in `MeetingWhenScreen`. Reservation periods do not.
- The trigger shows readable text plus context, never an id. Optional fields get "Išvalyti".
- No dialog inside a dialog: on mobile, a picker opened from a sheet replaces the sheet's content, with a back action.

## One search-hit presentation, contextual shells
Search hits render `SearchHitRow` from a `NormalizedSearchHit` (`normalizeHit()`); never hand-roll result rows. Use `SearchResultList` in dialogs, `CommandItem` in the palette, `InlineSearchField` in sheets and forms, and `UserSearchField` for people. ActionWindow cards stay contextual and share matches through `useSearchHitMatches`.
