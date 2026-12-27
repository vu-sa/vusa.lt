---
paths:
  - 'routes/console.php'
  - 'app/Jobs/**'
  - 'app/Listeners/RecordTaskRuns.php'
  - 'app/Services/Monitoring/**'
---

# Scheduled tasks and queued jobs

## Every schedule entry has a unique name and an explicit lock expiry
The name is the key in `scheduled_task_runs`, the status page and the alert. A bare `withoutOverlapping()` holds a crashed run's lock for 24 hours; an expiry shorter than the run lets a second one start. `NotificationScheduleTest` checks both.

## `Schedule::job()->withoutOverlapping()` guards only the dispatch
The lock is released once the job is queued, not when it has run. Put `ShouldBeUnique` on the job to stop two copies running.

## A failure has to reach the exit code
`RecordTaskRuns` alerts super admins from the exit code and `JobFailed`, so a command that isolates records `report()`s each error, carries on and returns `FAILURE` at the end. Print the reason: the end of the output is what the status page shows.
Findings are not failures; a command that must fail on findings is listed in `RecordTaskRuns::REPORTED_ELSEWHERE`.

## Heartbeats live in the database
`optimize:clear` flushes the cache on every deploy, so `/up` reads `TaskRunLog`, never a cache key.
