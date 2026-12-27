---
paths:
  - 'app/Models/Meeting.php'
  - 'app/Models/Vote.php'
  - 'app/Models/Pivots/AgendaItem.php'
  - 'app/Http/Requests/UpdateAgendaItemRequest.php'
  - 'app/Http/Controllers/Admin/AgendaItemController.php'
  - 'app/Enums/AgendaItemType.php'
  - 'app/Services/MeetingCompletionService.php'
  - 'app/Tasks/Handlers/AgendaCompletionTaskHandler.php'
  - 'resources/js/Composables/useAgendaItemStyling.ts'
---

# Meetings and agenda items

## Translatable meeting content: LT fallback, LT-pinned writes, full map only in the editor
`agenda_items.{title,description,student_position,public_title}`, `votes.{title,note}` and `meetings.description` are Spatie-translatable. Bilingual meetings are rare, so three rules hold:

1. All three models declare `getFallbackLocale(): 'lt'`. `config('app.fallback_locale')` is `en`, so without it an English request for an untranslated field returns `''` and the public page renders blank instead of falling back to Lithuanian.
2. A plain string on a translatable field is written to `lt`, never `app()->getLocale()` — an admin using the English UI still pastes Lithuanian agendas. `App\Http\Requests\Concerns\NormalizesTranslatableInput` does this in `prepareForValidation()`, so rules stay array rules (`title.lt` / `title.en`) and validation errors report on the dotted sub-key, not `title`. `AgendaItemController::store()` and `MeetingController::store()` pin `['lt' => $value]` explicitly.
3. The record editor and API edit sheet use `AgendaItemPresenter::editable()` for full translation maps. Public pages, sibling rows and meeting lists receive localized strings. `App.Entities.*` therefore stays typed `string`; the `{lt,en}` shape lives in `useAgendaItemAutosave.ts` (`TranslatedField`).

`meetings.title` is deliberately NOT translatable: it is regenerated from `start_time` on every save. `App\Support\MeetingTitle::for($meeting, $locale)` renders it per locale for the public `<title>`.

Typesense is pinned to Lithuanian (`getTranslation($field, 'lt')` in every `toSearchableArray()`), so `config/scout.php` needed no schema change and no reindex. Adding English search means adding `*_en` fields and reindexing.

## AgendaItemType::requiresVote() is the only place that decides which types need a vote
`voting` needs a recorded outcome; `informational`, `deferred`, `break` and `withdrawn` are complete on their own. That question used to be answered independently in three places, which had already drifted — `MeetingCompletionService` tested `=== 'informational'` (so a deferred item counted as incomplete) while `AgendaCompletionTaskHandler` accepted both. All three now go through the enum:

- `AgendaItemType::requiresVote()` for a single item.
- `MeetingCompletionService::itemIsComplete()` builds on it and is the one "filled-in item" rule: the meeting status, the completion task and the agenda item search index (`is_complete`) all call it.

A vote is filled in with a decision and, for external bodies, a student vote. `student_benefit` is an optional judgement: empty means not assessed, never missing, and consensus does not set it. The rule has two mirrors to change together: `IncompleteMeetingQueries` (SQL) and `isVoteComplete()` in `useAgendaItemStyling.ts`.

Adding a type means editing the enum only. Do not reintroduce a literal `'informational'` / `'deferred'` comparison anywhere.

Frontend counterpart: `useAgendaItemStyling.ts` mirrors the case list (`getAgendaItemStatus`, the status-meta map, `getNumberBadgeClass`, `getStatusText`, `getStatusIcon`, `getMeetingStatusSummary`) and `agendaItemTypes.ts` defines the shared picker options. `resources/js/Types/enums.ts` is generated — run `artisan typescript:transform` after touching the PHP enum, then `npm run build` to refresh the gitignored `lang/php_*.json`.

## Agenda item templates

Institution types offer a list of agenda templates, and each row names its own template if it uses one. Privacy, the allowed and starting `type`, and fixed flags (`fixedValues()`) come from the template definition, and `AgendaItem::normalizeTemplate()` applies them on every save. `MeetingCompletionService::itemIsComplete()` also checks the template's required fields.

Persisted field keys, option values and template enum cases are permanent. Rename them through a migration. Retire a template by removing it from the offered list and keeping its enum case.

## A template may ask for a confirmation
`AgendaTemplateDefinition::requiresConfirmation()` makes a filled-in item complete only once someone who may edit it confirms it (`confirmed_at`, through `ConfirmAgendaItems`), which also sends the waiting notice at once. The models clear it when the type, template, its data or a vote's outcome really changes, so a query-builder write to `votes` must clear it itself. A query that lists agenda item columns and reaches `itemIsComplete()` selects `confirmed_at`.

## Items waiting for the next body are worked out live
`App\Services\Meetings\PendingAgendaItems` is the only answer to "what waits for this body": a confirmed templated voting item, every outcome vote accepted, matching the link's `passes` rule. `agenda_item_handoffs` stores only what people did (added, dismissed, notified), never that an item waits. Rows carry the template's `carriedFields()`; the earlier vote and reasoning are reached only through the original item and its policy. Whoever may record the receiving body's meetings sees the rows without access to the original. Notifications never name the person. Creation goes through `CreateAgendaItems`, which locks the origin so two people cannot add it twice.

A new template joins by overriding `carriedFields()` and `passFilterField()`; nothing else knows about positions.
Its statistics come from `statisticsFields()`, by default the required dropdowns. `App\Actions\Visak\GetAgendaTemplateStatistics` counts only items the viewer may open and is never cached: the items are private.

## Pass the governance-scope flag into agenda item status helpers
For VU SA's own bodies (governance_scope === 'vusa', i.e. requiresStudentPerspective === false) the vote carries only a decision — student_vote/student_benefit are never filled. Any "is this decided?" judgement must take the scope flag: a decision alone means decided (getAgendaItemStatus(item, false) → decision_positive/decision_negative/neutral_decided). The default parameter is true (external bodies), where a decision without a student vote is deliberately 'no_vote'. Backend counterpart: VoteStatisticsCalculator::decisionOnlyStatistics() and Meeting::requiresStudentPerspective().

## Agenda completion progress follows the meeting's governance scope
AgendaCompletionTaskHandler must measure progress with MeetingCompletionService::voteIsComplete($vote, $meeting->requiresStudentPerspective()), never by hardcoding student_vote/decision. VU SA's own bodies (governance_scope 'vusa' — Parlamentas, Taryba, padaliniai) never fill student_vote/student_benefit, so a hardcoded check pinned every internal meeting's task at 0% forever. Same rule as Meeting::completion_status and the frontend's getAgendaItemStatus(item, requiresStudentPerspective). Existing tasks keep stale metadata until an agenda item is saved; `tasks:repopulate meeting` resyncs them, closing past meetings' open tasks without email.

## Meeting::outcomeSummary() is the one answer to how a meeting went
Search documents, the Gantt, public pages, admin lists and the institution preview all read `Meeting::outcomeSummary()`, backed by `VoteStatisticsCalculator::outcomeSummary()`. It counts agenda items, not votes, each by its outcome votes; a consensus counts as matching. Never recount in the frontend: `MeetingOutcome` renders the result and `getAgendaItemStatus()` stays per item. Pass the viewer so a private item they may read is counted; without one, private items are left out, and a hidden item also withholds `completion_status`. A list of someone else's meetings checks `view` per meeting, since seeing an institution does not grant its meetings.
