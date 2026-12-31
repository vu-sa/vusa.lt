---
paths:
  - 'app/Tasks/**'
  - 'app/Models/Task.php'
  - 'app/Models/Traits/HasTasks.php'
  - 'app/Http/Controllers/Admin/TaskController.php'
  - 'app/Actions/ResolveTaskAssignees.php'
  - 'app/Actions/ResolveTaskAudience.php'
  - 'app/Actions/ResyncTaskAssigneesForCadence.php'
  - 'app/Actions/Schedulable/**'
  - 'app/Listeners/HandleTaskCreated.php'
  - 'app/Console/Commands/SendTaskOverdueReminders.php'
  - 'app/Models/Cadence.php'
---

# Tasks

## Task assignment is stored, so every path that revives or re-scopes a task must re-resolve it
`task_user` is a snapshot. `ResolveTaskAudience` only drops assignees who have left the body, so it cannot rescue a roster that predates a nomination. For persisted meeting agenda tasks, use `MeetingAgendaTaskRoster::refresh()`.
- `AgendaCompletionTaskHandler::reopenIfNeeded()` re-resolves, because `ResyncTaskAssigneesForCadence` skips completed tasks.
- `Cadence::booted()` re-staffs on a date change or delete, over the union of the old and new dates: a meeting that fell *out* goes back to the membership. It lives on the model because dates also move from the meeting side (`SyncCadenceStartsFromMeeting`).

Coverage: `tests/Feature/Tasks/InstitutionSecretaryMailScopeTest.php`, which asserts real `notification_digest_queue` rows.

## Deleting a task requires detaching its assignees first
`task_user.task_id` is a RESTRICT foreign key, so `Task::booted()` detaches in a `deleting` hook. Never bypass it with a mass delete (`$model->tasks()->delete()` fires no model events). HasTasks deletes only open tasks (neither completed nor cancelled) on soft delete so completed and cancelled history survives, and deletes all tasks on permanent delete (including force-delete from the trash) or for models without soft deletes (`Reservation`). A restored meeting keeps any cancelled or completed agenda task, reopens a kept completed task with refreshed assignees when the agenda is incomplete, and otherwise creates an open one (`MeetingTaskSubscriber::handleMeetingRestored`); for other owners `tasks:repopulate` recreates the automatic ones. `TaskController::destroy()` uses the same `delete` policy for manual and automatic tasks.

## Notify a task's audience, not its assignee list
Never send a task notification to $task->users — use $task->notifiableUsers() (App\Actions\ResolveTaskAudience). Assignment is snapshotted at the meeting's date by ResolveTaskAssignees, so backfilling an old sitting files the task on that term's roster; mailing it is wrong in both directions. The audience is the assignees who belong to the body (duty holder or nominated administrator) BOTH on the task's date and today. Deliberately unfiltered: manual tasks (a person picked those assignees) and tasks with no institution behind them (reservation pickup/return stays with the participants). Reservation approval tasks instead follow current reservation-handling purpose holders; reconcile them before reminders and preserve completed task assignees.

## A person's own list shows current work; ended terms are derived, never unassigned
`Task::fromPastTermOf($user)` (bodies from `GetInstitutionIdsUserServes`) hides automatic meeting and institution tasks of bodies the user has left from the badge, Pradžia and the `mine` list, where `past_terms=1` brings them back. Any new "my open tasks" read must exclude them too; record pages and the `tenant` scope must not. `task_user` is left alone, so an extended term restores the tasks. Agenda tasks stay on a former duty holder's list for `HasNoCurrentAgendaAssignees::GRACE_DAYS`, since they may still edit the meetings they sat in; mail still stops with the term.

## A person's own list holds the next 14 days
`Task::later()` is an automatic task due after `Task::UPCOMING_DAYS`: a long list discourages people, and nobody can act on it yet. The badge, Pradžia and the `mine` list use `notLater()`, `later=1` shows the rest, and any new "my open tasks" read must do the same; record pages and the `tenant` scope must not. Manual and approval tasks are never "later", because a person waits for them. Keep the window longer than the longest `TASK_REMINDER_DAY_OPTIONS`, so no reminder names a hidden task.

## A cancelled agenda task stays closed
`tasks:cancel-ownerless` cancels agenda tasks nobody assigned can be asked about any more. Agenda edits must not reopen a cancelled one and nothing may create another for that meeting; otherwise the daily run and the next edit undo each other.

## Only a person-assigned task sends "Nauja užduotis"
`HandleTaskCreated` skips every auto-completable `ActionType`. A system task is announced by whatever created it (the meeting notice, reservation status, approval request, "Ar vyko posėdis?"), and `TaskNotifier` reminds before the deadline. The meeting agenda task's carriers therefore get `MeetingCreatedNotification` (not the creator), so `NotificationAudience` lists `meeting_created` for duty holders.
