---
paths:
  - 'app/Models/Cadence.php'
  - 'app/Models/CadenceStart.php'
  - 'app/Policies/CadencePolicy.php'
  - 'app/Policies/CadenceStartPolicy.php'
  - 'app/Actions/Cadences/**'
  - 'app/Http/Requests/Cadences/**'
  - 'resources/js/Components/Cadences/**'
  - 'app/Http/Requests/UpdateInstitutionSecretariesRequest.php'
---

# Cadences

## One shared list of years; institutions only shift the edges
`cadences` is the only list of years, and its rows never overlap. `cadence_starts` says when a cadence begins at one institution, by a meeting or a plain date. A duty or an institution may follow another institution's beginnings (`cadence_institution_id`).
- Terms are elected at conferences, so a beginning belongs to an institution, never to a duty type or a fixed day.
- Following is one step only: whoever follows X uses X's own beginnings, even when X follows someone else.
- `ResolveCadenceWindows` is the only place that applies this. It returns unsaved copies with shifted dates; never save one, and never compare a record with raw `cadences` dates.
- A cadence ends the day before the next one begins. Years after the last recorded beginning repeat its day (`projected`); years before the first one keep the shared dates.
- Goals and statistics use the shared dates on purpose.

## A meeting owns the date it gives
`SyncCadenceStartsFromMeeting` moves a beginning with its meeting, unless the cadences would fall out of order. A deleted meeting leaves the date in place. Saved duty periods are never rewritten.
A meeting in a payload is resolved through `MeetingPolicy::view`. Recording a beginning needs `update` on the institution, following needs `update` on each follower.

## Secretaries hang on the shared cadence
Their window is their institution's. When an edge moves, `ResyncTaskAssigneesForCadence` reassigns open meeting tasks of every institution that follows it.
`ResolveCadenceForInstitution` resolves strictly by containment and never falls forward: null makes a meeting from before the first cadence fall back to the members active then.
