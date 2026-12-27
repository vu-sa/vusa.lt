---
paths:
  - 'app/Models/Cadence.php'
  - 'app/Policies/CadencePolicy.php'
  - 'app/Actions/Cadences/**'
  - 'app/Http/Requests/Cadences/**'
  - 'resources/js/Components/Cadences/**'
  - 'app/Http/Requests/UpdateInstitutionSecretariesRequest.php'
---

# Cadences

## Cadences are plain date ranges owned by their institution
A row with `institution_id` NULL belongs to the global ladder; any other is an override, and an institution holding even one override stops using the ladder. `ResolveCadenceForDuty::pick`, `AnalyzeDutiableTimeline::applicable`, `PlanDutiableTimelineChanges::applicable` and `ResolveCadenceForInstitution` all repeat this rule: change the four together.
- No `label` column: `Cadence::label()` derives the name from the dates.
- Uniqueness is `(institution_id, start_date)`. MySQL treats NULLs as distinct, so `CadenceRequest` carries the `whereNull('institution_id')` rule.
- No generator, on purpose: terms are typed by hand and `CadenceSettings::windowFor()` only prefills a new row.
- `CadencePolicy` delegates to the owner: the ladder needs `manage-settings`, an override needs `InstitutionPolicy::update`. The `institution_id` in the payload decides, never the page that posted.

## A cadence boundary may be anchored to a meeting
`start_meeting_id` / `end_meeting_id` are optional. The stored dates stay authoritative, and nothing that reads a cadence knows about anchors.
- The meeting owns the date. `CadenceRequest::prepareForValidation()` overwrites the posted date from the anchor, and `Meeting::syncAnchoredCadences()` pushes a moved `start_time` through `SyncCadenceDatesFromAnchors`. Save through the model, never the query builder.
- Any meeting may be an anchor, another body's included, but only one the editor may see: `CadenceRequest::anchorMeeting()` resolves it through `MeetingPolicy::view`, never a bare `exists`. The global ladder anchors to nothing.
- The payload names the meeting's institution, so the form can label a meeting that belongs to another body.

## A cadence id from a payload is an IDOR
Resolve it *through* the institution: its own overrides when it has any, otherwise only global rows, as `UpdateInstitutionSecretariesRequest::applicableCadenceRule()` does.

## Cadences of one ladder never overlap
`CadenceRequest::after()` refuses it and `SyncCadenceDatesFromAnchors::forMeeting()` leaves the dates alone when a moved meeting would cause it; both ask `Cadence::overlaps()`. Rows saved before a term ended the day before its closing meeting share that one day, which is allowed.

## ResolveCadenceForInstitution never falls forward
It resolves strictly by containment, unlike the other three. Secretaries must not apply to a meeting held before the term existed; null makes historical meetings fall back to the members active then.
