---
paths:
  - 'app/Actions/Reservations/MergeReservations.php'
  - 'app/Events/RecordUpdated.php'
  - 'app/Http/Controllers/Admin/{AgendaItem,Document,Meeting,Reservation}Controller.php'
  - 'app/Http/Middleware/CollectLiveRecordChanges.php'
  - 'app/Jobs/DiscoverSharepointDocumentsJob.php'
  - 'app/Models/{AgendaItemNote,Meeting,Reservation,Task,Vote}.php'
  - 'app/Models/Pivots/{AgendaItem,InstitutionMeeting,ReservationResource,ReservationUser}.php'
  - 'app/Observers/LiveRecordObserver.php'
  - 'app/Services/{ApprovalService,LiveRecordChanges}.php'
  - 'app/Support/LiveRecords.php'
  - 'routes/channels.php'
---

# Live record props

- Pass a `PrivateChannel` to `Inertia::live()`. Record subscriptions require the record's `view` ability. Summary viewers get plain props. Discovery subscriptions require document creation permission.
- Keep `record.updated` payloads to `actor` and `at`. The partial reload applies the current viewer's policies to the record data.
- Register changes through the scoped `LiveRecordChanges` collector. Only committed changes count, and each record refreshes once at HTTP termination or at the end of a queue worker attempt. Track bulk writes explicitly.
- Collaborative agenda notes use their own channel. Saves of `AgendaItemNote`, including HTML and Y.js state, skip the record collector.
