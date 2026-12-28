---
paths:
  - 'app/Services/ResourceCapacityCalculator.php'
  - 'app/Services/ApprovalService.php'
  - 'app/Tasks/Synchronizers/{InstitutionActivity,ReservationReview}TaskSynchronizer.php'
  - 'app/Console/Commands/{CancelOwnerlessTasks,RepopulateTasks}.php'
  - 'app/Actions/HasNoCurrentAgendaAssignees.php'
  - 'app/Actions/Dutiables/AnalyzeDutiableTimeline.php'
  - 'app/Http/Requests/StoreDutiableRequest.php'
  - 'app/ValueObjects/MailingListDiff.php'
---

# Tolerated data gaps

People don't always record what happened, so the app deliberately works around it here. These are decisions, not bugs: don't "fix" one in passing. They are also the list to revisit if recording habits improve. Add an entry when you build another one.

## Returns are not marked
- **App does:** a booking stops holding stock at its end time, returned or not (`ResourceCapacityCalculator::available()`).
- **Cost:** an item that really is still out can be booked again and handed out twice on paper.
- **Tighten when:** managers mark returns reliably. Then overdue lent items could keep holding stock.

## Reservation requests are left undecided
- **App does:** once an item's end time passes, the nightly `ReservationReviewTaskSynchronizer::reconcileAll()` cancels its approval task. The item stays `created`; a later date creates a new task.
- **Cost:** the request never gets an answer on record, and nobody is asked for one.
- **Tighten when:** managers decide every request in time. Then an undecided one could be rejected with a notice to its owner.

## Agendas are left unfinished at the end of a term
- **App does:** `tasks:cancel-ownerless` cancels the agenda task once none of its assignees has served in the body for 30 days (`HasNoCurrentAgendaAssignees`). New reps don't inherit it. Until then it stays on the leaving reps' own lists.
- **Cost:** the meeting's record stays incomplete and nobody is asked again.
- **Tighten when:** reps close their agendas before leaving. Then an unfinished one could go to the successor or coordinator.

## Old reservation requests are never closed
- **App does:** a manager closes one in a single step (`ApprovalService::fastForward()`), recorded as approved, handed out and returned.
- **Cost:** the history shows a loan that may never have happened.
- **Tighten when:** few stale requests are left. Then closing could ask whether the item was collected.

## Terms have no end date
- **App does:** an open term counts as held. The timeline only notes it once the cadence it began in is over (`AnalyzeDutiableTimeline`).
- **Cost:** someone who left keeps access, tasks and mail until an admin ends the term.
- **Tighten when:** end dates are always entered. Then assigning a rep could require one.

## Meetings are not recorded
- **App does:** `tasks:repopulate institution` asks "Ar vyko posėdis?" once a body is past its meeting periodicity.
- **Cost:** extra mail for bodies that simply didn't meet, and activity numbers that lag.
- **Tighten when:** meetings are recorded within days.

## Former members have no known email
- **App does:** a person can be created without an address (`StoreDutiableRequest`).
- **Cost:** they can't be mailed, and duplicates are harder to spot.
- **Tighten when:** history is filled in. Then current and future terms could require an address.

## A full change of reps stops the mailing list sync
- **App does:** when more than half of a list would be removed, the sync leaves it untouched as "Laukia peržiūros" until someone confirms the differences (`MailingListDiff::needsReview()`). A wrong source must not empty a list.
- **Cost:** when a whole body changes on one day, its former reps keep getting the list's mail, and the new ones get none, until then.
- **Tighten when:** lists are checked right after each change of term, or the sync can tell ended terms from a wrong source.

## Nested duty dates can extend beyond the base duty

- **App does:** `AnalyzeDutiableTimeline` warns when adjacent base terms leave a nested term uncovered, allowing one day at the edges. The editor offers no automatic date fix.
