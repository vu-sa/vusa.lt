---
paths:
  - 'app/Http/Middleware/ConvertOffsetDatesToAppTimezone.php'
  - 'app/Http/Requests/**'
  - 'database/migrations/**'
  - 'resources/js/Utils/dateTime.ts'
  - 'resources/js/Components/AdminForms/**'
  - 'resources/js/Components/ActionWindow/**'
---

# Time

## Datetimes are stored as zone-less Vilnius time
`config('app.timezone')` is Europe/Vilnius and the database keeps the wall clock without an offset, so `DATE()` and "today" need no conversion and a meeting keeps its hour if clock-change rules change. Don't move to UTC. Something held in another zone gets its own `timezone` column.
- Known cost: the hour that repeats in October is ambiguous.
- A column holding an hour is `dateTime`, never `date`: MariaDB drops the time, SQLite tests keep it.

## Requests may send an offset
`ConvertOffsetDatesToAppTimezone` turns every ISO value with `Z` or an offset into Vilnius time, so requests and controllers never convert. Editor recovery drafts are exempt. A client timestamp that must come back unchanged needs the same exemption.

## End dates are inclusive, except in exports
Duty terms, cadences, check-ins and all-day events count their last day. ICS `DTEND` and Google links are exclusive: add a day there only.

## Reading a stored time in the browser
`new Date()` on a zone-less string uses the browser's zone (linted for `form` and `draft` values).
- Show or compare: `parseDate()`.
- Pickers sending an instant: `parseDate()` with `:time-zone="VILNIUS_TIMEZONE"`.
- Pickers sending a wall clock: `toPickerDate()` in, `toNaiveDateTimeString()` out. `fromNaiveDateTimeString()` reads back a string the browser wrote itself.
- Day only: `DatePicker` speaks noon UTC, read with `toIsoDay()`.
