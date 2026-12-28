---
paths:
  - 'app/Actions/GetInstitution*.php'
  - 'app/Actions/{GetMeetingOverseers,ResolveMeetingNotificationAudience,ResolveMailingListMembers,ResolveTaskAssignees,ResolveTaskAudience}.php'
  - 'app/Services/{MeetingRepresentative,Responsibility,CommentRecipient}Resolver.php'
  - 'app/Tasks/Subscribers/**'
  - 'app/Models/InstitutionSecretary.php'
  - 'app/Services/CommentableMentionResolver.php'
  - 'app/Console/Commands/SendMeetingReminders.php'
  - 'app/Notifications/**'
---

# Audiences: who is in a group of people

## Relations are named by the dates they cover
| Name | Covers | Use for |
|---|---|---|
| `User::duties()` / `tenants()`, `Duty::users()`, `Institution::users()`, `Meeting::users()` | every term ever held | history, lineage, the duty page |
| `current_duties()`, `current_users()`, `Dutiable::activeOn()` | started and not ended | who holds it, contacts, mail, counts |
| `current_or_upcoming_duties()` / `current_or_upcoming_tenants()`, `Dutiable::notEnded()` | not ended | permissions, "my units", seats, quotas, upcoming reps |

The default name is the all-time one. `AllTimeRelationsConventionTest` keeps it out of policies, requests, middleware, notifications, tasks, `app/Actions` and `app/Services` unless the use is allowlisted with a reason.

## Notification audiences are date-scoped
Never build a notification audience from an all-time relation: a body with turnover notifies everyone who ever held a seat. Use the actions below.

## One word per group of people — "secretary" means a nominated row, nothing else
Each action answers one checkable question; do not reuse a name for a union of them.

- `GetInstitutionSecretaries` — nominated for a term (`institution_secretaries` rows). "Secretary" means this and only this, in code and in the UI.
- `GetInstitutionMembers` — every duty holder there on a date (reminders, comment/mention pools). Not type-filtered: the chair must still be reminded of their own sitting.
- `GetInstitutionRepresentatives` / `MeetingRepresentativeResolver` — only duties holding the `StudentRepresentation` purpose (`Duty::holdingPurpose()`), on a date (display, and the task fallback). Never find a group of people by duty type slug or by a role id in settings: "who does or is told" is a responsibility purpose (`ResponsibilityResolver`), "who may" is a permission, "what it is called" is a duty type.
- `GetInstitutionFollowersToNotify` — opted in via `institution_follows`, filtered by meeting visibility.
- `GetMeetingOverseers` — the by-position audience: institution managers ∪ tenant-visibility roles ∪ global-visibility roles ∪ the nominated secretaries.
- `ResolveMeetingNotificationAudience` — overseers ∪ followers. The only one meeting notifications should call.
- `ResolveSeasonGreetingAudience` — the Christmas greeting: representatives ∪ everyone in the `SystemDutyType::Coordinator` type tree (chairs and administrators included). "All coordinators" is a name, not work they do, so the type from settings is right here; for work, use a purpose.
- `ResolveMailingListMembers` — who belongs on a managed Mailman list ("konferencija") today: its sources (duties, duty/institution types, institutions, responsibilities, other lists, manual emails) minus exclusions, one address per person, an assignment's `additional_email` winning over `users.email`; in duty-mailbox mode a seat without a mailbox follows `via_dutiable_id` to its source assignment's email, then that duty's mailbox, before falling back to `users.email`. The only answer to "who is on a list"; Mailman is written only by `SyncMailingList`.
- `ResolveTaskAssignees` — the single decision point for *task* assignment: nominated secretaries for the term, else date-scoped representatives. A replacement, not a union; that is what keeps a 46-seat body's sitting out of 46 inboxes. `ResolveTaskAudience` (which assignees still hear about it) is distinct — see tasks.md.

## A meeting reminder may arrive before the term does
Deliberate exception to "no mail before a term starts" (`permissions.md`): reminders go to whoever holds a duty on the meeting date, so someone whose first meeting is on their first day hears about it in time.

## Secretaries are not members
`institution_secretaries` is `(institution_id, cadence_id, user_id)`. A secretary must never feed `Institution::users()`, `duties.current_users`, `toSearchableArray()['current_user_names']` or the public contacts. It does widen `InstitutionAccessService::getAccessibleInstitutionIds()` and the dashboard, flagged `is_secretary`, until the cadence ends; read it through `InstitutionAccessService::getSecretariedInstitutionIds()`, since `User::secretariedInstitutions()` spans every term. Meetings held in the cadence stay readable (`MeetingAccessService`).

Write rows through the `InstitutionSecretary` model, never `secretaries()->sync()/attach()/detach()` — BelongsToMany writes go through the raw query builder, so no model events fire and the access-cache invalidation in `booted()` is skipped. Same trap as the dutiables pivot (see app.md).

## Staging mail is opt-in per notification and goes only to whoever caused it
Staging's default mailer stays `log` (StagingIsolationService enforces it). A notification may mail on staging only by implementing `Contracts\SendsMailOnStaging`; NotificationRouter then routes it to `stagingMailRecipient()`'s users.email (never duty inboxes, which the scrub leaves real), BlockExternalNotificationsOnStaging drops it when that is null or @staging.invalid, and its toMail() names `->mailer('smtp')` on staging only.
Return null for automatic sends (tasks, scheduler) so they never mail. Opting in also needs a `StagingNote topic="mail"` at the send point.
