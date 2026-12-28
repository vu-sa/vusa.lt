---
paths:
  - 'app/Models/Meeting.php'
  - 'app/Models/PublicMeeting.php'
  - 'app/Models/InstitutionType.php'
  - 'app/Models/Vote.php'
  - 'app/Models/Pivots/AgendaItem.php'
  - 'app/Http/Requests/UpdateAgendaItemRequest.php'
  - 'app/Models/AgendaItemHandoff.php'
  - 'app/Policies/AgendaItemHandoffPolicy.php'
  - 'app/Services/Meetings/**'
  - 'app/Http/Controllers/Admin/{AgendaItem,PendingAgendaItem}Controller.php'
  - 'resources/js/Components/AgendaItems/AgendaItemJourney*.vue'
  - 'app/Http/Controllers/Public/{Contact,PublicPage}Controller.php'
  - 'app/Enums/AgendaItemType.php'
  - 'app/Services/{InstitutionScopeResolver,MeetingCompletionService,VoteStatisticsCalculator}.php'
  - 'app/Tasks/Handlers/AgendaCompletionTaskHandler.php'
  - 'resources/js/Composables/useAgendaItemStyling.ts'
---

# Meetings and agenda items

## Governance scope is an InstitutionType flag, inherited down the type tree
`institution_types.extra_attributes['governance_scope']` says whether a body is one of VU SA's own (`vusa`) or an external one (`vu` / `national` / `international`). Only root types declare it.
- Read it through `InstitutionScopeResolver` (one cached query), never `InstitutionType::getParentsAndSelf()`, which N+1s across a listing.
- A type carries exactly one scope. A body that belongs elsewhere gets its own type, never a per-institution exception. Untyped institutions default to `University`.
- Behaviour keys off `isExternal()`, never `=== University`: national and international bodies are external too.

## VU SA's own bodies record only a decision
`Meeting::requiresStudentPerspective()` is false when every institution is `vusa`-scoped, because the representatives *are* the organisation; one external institution flips it to true. Every judgement of "decided" or "complete" takes that flag and never tests `student_vote` directly:
- Backend: `MeetingCompletionService::voteIsComplete($vote, $meeting->requiresStudentPerspective())` and `VoteStatisticsCalculator::decisionOnlyStatistics()`, which reports `neutral` alignment.
- Frontend: `getAgendaItemStatus(item, requiresStudentPerspective)`. It defaults to true, where a decision without a student vote is `no_vote`.
- Existing tasks keep stale progress until an item is saved; `tasks:repopulate meeting` resyncs them without email.

## Meeting-page visibility is settings-only; a published event is a separate display
- `Meeting::isPubliclyVisible()` is the only answer to "may the public see the meeting page and its search entry". It depends on `MeetingSettings::public_meeting_institution_type_ids`, never on a linked calendar event.
- A published event shows the agenda and documents inline on the *event* page regardless (`PublicPageController::meetingBehind()`). A link from the event to the meeting page checks its `is_publicly_visible` first.
- The meeting owns the timing: `start_time`/`end_time` push to `calendar.date`, never back. `calendar.meeting_id` has no rule in `CalendarRequest`, on purpose.

## Translatable meeting content: LT fallback, LT-pinned writes
`agenda_items.{title,description,student_position,public_title}`, `votes.{title,note}` and `meetings.description` are translatable.
1. All three models declare `getFallbackLocale(): 'lt'`; the app fallback is `en`, which would render blanks.
2. A plain string is written to `lt`, never `app()->getLocale()`: an admin using the English UI still pastes Lithuanian agendas. `NormalizesTranslatableInput` does it in `prepareForValidation()`, so rules and errors use `title.lt` / `title.en`; both `store()` methods pin `['lt' => $value]`.
3. Only the editor gets full maps (`AgendaItemPresenter::editable()`, `TranslatedField` in `useAgendaItemAutosave.ts`). Everything else receives localized strings.

`meetings.title` is not translatable: it is regenerated from `start_time`, and `App\Support\MeetingTitle::for($meeting, $locale)` renders it per locale. Typesense is pinned to Lithuanian; English search would need `*_en` fields and a reindex.

## AgendaItemType::requiresVote() decides which types need a vote
`voting` needs a recorded outcome; the other types are complete on their own. Never compare type literals; adding a type means editing the enum.
- `MeetingCompletionService::itemIsComplete()` is the one "filled-in item" rule for the meeting status, the task and the search index.
- A vote is filled in with a decision and, for external bodies, a student vote. `student_benefit` is optional: empty means not assessed, and consensus does not set it.
- Two mirrors change together with it: `IncompleteMeetingQueries` (SQL) and `isVoteComplete()` in `useAgendaItemStyling.ts`, which also mirrors the case list. `agendaItemTypes.ts` holds the picker options.
- After touching the enum run `artisan typescript:transform`, then `npm run build` for the gitignored `lang/php_*.json`.

## Agenda item templates
Institution types offer templates, and each row names its own if it uses one. Privacy, allowed and starting `type`, and fixed flags (`fixedValues()`) come from the definition; `AgendaItem::normalizeTemplate()` applies them on every save, and completion checks the required fields.

Persisted field keys, option values and template enum cases are permanent: rename them through a migration, and retire a template by removing it from the offered list.

A new template joins the waiting list by overriding `carriedFields()` and `passFilterField()`. Its statistics come from `statisticsFields()`, by default the required dropdowns. `App\Actions\Visak\GetAgendaTemplateStatistics` counts only items the viewer may open and is never cached.

## A template may ask for a confirmation
With `AgendaTemplateDefinition::requiresConfirmation()` a filled-in item is complete only once an editor confirms it (`confirmed_at`, through `ConfirmAgendaItems`), which also sends the waiting notice. The models clear it when the type, template, its data or a vote's outcome changes, so a query-builder write to `votes` must clear it itself. A query that lists columns and reaches `itemIsComplete()` selects `confirmed_at`.

## Items waiting for the next body are worked out live
`App\Services\Meetings\PendingAgendaItems` is the only answer: a confirmed templated voting item, every outcome vote accepted, matching the link's `passes` rule. `agenda_item_handoffs` stores only what people did, never that an item waits.
- Rows carry the template's `carriedFields()`. Whoever records the receiving body's meetings also opens the item's own page (`PendingAgendaItemController`) without access to the original: the decision, the students' vote and `sharedPositionFields()`, nothing else. Without a valid confirmation the page keeps only the conversation.
- `AgendaItemJourney` is the one place both bodies see the way of an item, and the only one that confirms it on its page. Add a new hand-off state there, never beside it.
- Notifications never name the person. Creation goes through `CreateAgendaItems`, which locks the origin.
- `AgendaItemPresenter::confirmation()` shows who will be told before anyone confirms. It reads the same audiences as the sending code (`GetAgendaHandoffRecipients`, `ResolveAgendaCompletionAudience`), so change those, never the preview.
- The bodies talk in the hand-off's own comments (`agendaItemHandoff` in `Commentables`), read through `AgendaItemHandoffPolicy`. It never opens either item, notices use `AgendaItemHandoff::title`, and there is no `update` ability, so one body cannot delete the other's words.
- Items without a template can follow a `PendingAgendaItems::PLAIN` rule, switched off: `InstitutionPassesRequest` refuses the key. Turning it on needs the relationship form to offer it and `PendingAgendaPicker` to add a row without a template schema.

## Meeting::outcomeSummary() is the one answer to how a meeting went
Search, the Gantt, public pages, lists and previews read it. It counts agenda items by their outcome votes; a consensus counts as matching. Never recount in the frontend: `MeetingOutcome` renders it, and `getAgendaItemStatus()` stays per item.
Pass the viewer so a private item they may read is counted; without one, private items are left out and a hidden item withholds `completion_status`. A list of someone else's meetings checks `view` per meeting: seeing an institution does not grant its meetings.
