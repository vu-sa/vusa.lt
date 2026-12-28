---
paths:
  - 'app/Actions/Reservations/MergeReservations.php'
  - 'app/Events/RecordUpdated.php'
  - 'app/Http/Controllers/Admin/{AgendaItem,Document,Meeting,Reservation}Controller.php'
  - 'app/Http/Middleware/CollectLiveRecordChanges.php'
  - 'app/Jobs/DiscoverSharepointDocumentsJob.php'
  - 'app/Models/{AgendaItemNote,Calendar,Meeting,Reservation,Task,Vote}.php'
  - 'app/Models/Pivots/{AgendaItem,InstitutionMeeting,ReservationResource,ReservationUser}.php'
  - 'app/Observers/LiveRecordObserver.php'
  - 'app/Services/{ApprovalService,LiveRecordChanges}.php'
  - 'app/Support/LiveRecords.php'
  - 'routes/channels.php'
  - 'resources/js/Plugins/inertiaLive.ts'
  - 'resources/js/Composables/useLiveChanges.ts'
  - 'resources/js/Composables/useLiveRowMotion.ts'
  - 'resources/js/Components/Layouts/LiveUpdateMark.vue'
---

# Live record props

- Pass a `PrivateChannel` to `Inertia::live()`. Record subscriptions require the record's `view` ability. Summary viewers get plain props. Discovery subscriptions require document creation permission.
- Keep `record.updated` payloads to `actor`, `at` and `deleted`. The partial reload applies the current viewer's policies to the record data.
- Register changes through the scoped `LiveRecordChanges` collector. Only committed changes count, and each record refreshes once at HTTP termination or at the end of a queue worker attempt. Track bulk writes explicitly.
- Collaborative agenda notes use their own channel. Saves of `AgendaItemNote`, including HTML and Y.js state, skip the record collector.
- A deleted record is announced, never reloaded: its 404 would open over the reader's work.
- `inertiaLive.ts` holds every refresh while a dialog is open or a text field has focus. A page that autosaves its own form may have live props only if it merges them into the form and sends just the changed fields, as `useAgendaItemAutosave` does (`adoptServer`).
- Show another person's change with `useLiveChanges`: `LiveUpdateMark` in the record's `eyebrow-action` slot and `LIVE_WASH_CLASS` on changed rows. The list calls `useLiveRowMotion`, its rows carry `data-row-key` and the parts worth pointing at `data-live-part`. No toasts; those answer the reader's own actions.
- `apiRequest` sends `X-Socket-ID` (the transport registers it), so a tab never hears its own save. Other request helpers must send it too.
