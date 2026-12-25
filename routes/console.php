<?php

use App\Actions\Notifications\RecordNotificationDelivery;
use App\Actions\Schedulable\TaskNotifier;
use App\Jobs\CheckKnowledgeSourceUrlsJob;
use App\Jobs\DiscoverSharepointDocumentsJob;
use App\Jobs\QueueHeartbeat;
use App\Jobs\SyncFileableFilesJob;
use App\Jobs\SyncStaleDocumentsJob;
use App\Models\ContentEditorDraft;
use App\Models\PendingUpload;
use App\Models\ReservationDraft;
use App\Models\User;
use App\Services\Learning\PersistDetectedLearningProgress;
use App\Services\SystemMonitorService;
use App\Tasks\Synchronizers\ReservationReviewTaskSynchronizer;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands and scheduled tasks. Each Closure is bound to a command
| instance allowing a simple approach to interacting with each
| command's IO methods.
|
*/

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled Tasks
|--------------------------------------------------------------------------
*/

// Daily SharePoint document sync - runs at 2 AM to avoid peak usage
Schedule::job(new SyncStaleDocumentsJob)
    ->dailyAt('02:00')
    ->name('sync-stale-documents')
    ->withoutOverlapping(30); // Prevent overlapping runs, timeout after 30 minutes

// SharePoint archive → Dokumentai: changes every 15 minutes; the job itself turns one run a week into
// a full listing, which catches deletions older than the change feed's memory.
Schedule::job(new DiscoverSharepointDocumentsJob)
    ->everyFifteenMinutes()
    ->name('discover-sharepoint-documents')
    ->withoutOverlapping(30);

// Check external knowledge sources daily and refresh changed previews.
Schedule::job(new CheckKnowledgeSourceUrlsJob)
    ->dailyAt('02:30')
    ->name('check-knowledge-source-urls')
    ->withoutOverlapping(30);

// Weekly sync of FileableFiles to detect externally deleted files
Schedule::job(new SyncFileableFilesJob)
    ->weeklyOn(1, '02:15')
    ->name('sync-fileable-files')
    ->withoutOverlapping(60);

// =====================================================================
// NOTIFICATION SCHEDULING
// =====================================================================

// Process notification digests - runs hourly to check user preferences
Schedule::command('agenda-items:notify-waiting')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('notifications:send-digests')
    ->hourly()
    ->name('notification-digests')
    ->withoutOverlapping(10);

Schedule::call(fn () => app(ReservationReviewTaskSynchronizer::class)->reconcileAll())
    ->dailyAt('00:05')
    ->timezone('Europe/Vilnius')
    ->name('reservation-review-handover')
    ->withoutOverlapping(30);

// Task reminders: each user chooses one interval.
Schedule::call(function (): void {
    foreach (User::TASK_REMINDER_DAY_OPTIONS as $days) {
        TaskNotifier::notifyDaysLeft($days);
    }
})->dailyAt('08:00')
    ->name('task-reminders');

// Meeting reminders - runs every 30 minutes to catch all reminder windows
Schedule::command('notifications:meeting-reminders')
    ->everyThirtyMinutes()
    ->name('meeting-reminders')
    ->withoutOverlapping(5);

// Duty expiry reminders - runs daily at 9 AM (30 days before end)
Schedule::command('notifications:duty-expiry-reminders')
    ->dailyAt('09:00')
    ->name('duty-expiry-reminders');

// Access changes - the day a duty term begins or ends (U14)
Schedule::command('notifications:access-changes')
    ->dailyAt('09:05')
    ->name('access-change-notices');

// Overdue summaries enter the queue before the Monday 15:00 digest.
Schedule::command('notifications:task-overdue-reminders')
    ->weeklyOn(1, '14:30')
    ->name('task-overdue-reminders');

Schedule::command('tasks:cancel-ownerless')
    ->dailyAt('09:45')
    ->name('cancel-ownerless-agenda-tasks')
    ->withoutOverlapping();

// Periodicity gap tasks - runs daily at 10 AM to create tasks for institutions approaching their
// meeting periodicity threshold, and to ask "Ar vyko posėdis?" once they are overdue
Schedule::command('tasks:repopulate institution')
    ->dailyAt('10:00')
    ->name('periodicity-gap-tasks')
    ->withoutOverlapping(15);

// =====================================================================
// SEARCH INDEX SYNC
// =====================================================================

// The frequent sweep catches transitions that don't fire model events.
Schedule::command('search:sync-public')
    ->everyFiveMinutes()
    ->name('sync-public-search-index')
    ->createMutexNameUsing('schedule:sync-public-search-index')
    ->withoutOverlapping(5);

// After staging's 04:00 database refresh, in the background so it never holds up the scheduler.
Schedule::command('search:sync-public --full')
    ->weeklyOn(0, '05:17')
    ->name('reconcile-public-search-index')
    ->createMutexNameUsing('schedule:sync-public-search-index')
    ->withoutOverlapping(60)
    ->runInBackground();

// An institution's activity status drifts with the calendar alone, so the admin index is
// refreshed nightly; meeting and check-in saves update it in between.
Schedule::command('institutions:refresh-activity-status')
    ->dailyAt('02:30')
    ->name('refresh-institution-activity-status')
    ->withoutOverlapping(30);

// Documents flip in-effect status at midnight Vilnius without a SharePoint edit.
Schedule::command('documents:refresh-effect-status')
    ->dailyAt('00:10')
    ->timezone('Europe/Vilnius')
    ->name('refresh-document-effect-status')
    ->withoutOverlapping(15);

// Mailing lists: membership follows duties (terms end with no save to react to), and the
// archive copy and list stats follow Mailman. Both are no-ops until Mailman is configured.
Schedule::command('mailing-lists:sync')
    ->dailyAt('04:00')
    ->name('sync-mailing-lists')
    ->withoutOverlapping(30);

Schedule::command('mailing-lists:import')
    ->dailyAt('04:30')
    ->name('import-mailing-lists')
    ->withoutOverlapping(30);

Schedule::command('mailing-lists:fetch-archives')
    ->hourly()
    ->name('fetch-mailing-list-archives')
    ->withoutOverlapping(30);

// Prune stale digest items so a stalled mail pipeline cannot build an
// unbounded backlog of notifications nobody will ever want to read.
// The cutoff is deliberately conservative: a shorter one risks deleting
// digests that are merely undelivered rather than genuinely stale.
Schedule::command('notifications:prune-digests --older-than=30 --force')
    ->daily()
    ->name('prune-notification-digests')
    ->withoutOverlapping(10);

// Delivery keys only need to outlive the reminder catch-up window and queue retries.
Schedule::call(fn () => RecordNotificationDelivery::prune(now()->subDays(60)))
    ->daily()
    ->name('prune-notification-deliveries');

// =====================================================================
// BACKUPS & RETENTION
// =====================================================================

// Until now a backup only existed if somebody deployed, so a quiet week left
// the newest dump a week old. Runs before the retention sweeps below so the
// day's backup captures the rows they are about to delete.
Schedule::command('deployment:backup')
    ->dailyAt('01:30')
    ->name('database-backup')
    ->withoutOverlapping(60);

// Telescope was 53% of the production database (334 MB) and 92% of staging's
// (1.5 GB) because nothing ever pruned it, on a disk that is 86% full.
Schedule::command('telescope:prune --hours=168')
    ->daily()
    ->name('prune-telescope')
    ->withoutOverlapping(30);

// Retention comes from config/activitylog.php (clean_after_days), which was
// already set to 365 — the command was simply never scheduled. Persist detected
// learning steps first so pruning old meeting-creation logs never reopens them.
Schedule::command('activitylog:clean')
    ->weeklyOn(0, '02:30')
    ->name('clean-activity-log')
    ->before(fn () => app(PersistDetectedLearningProgress::class)->execute())
    ->withoutOverlapping(60);

// Staging tracks production's data as well as its code. The command refuses to
// run outside APP_ENV=staging on its own, but scheduling it only there keeps it
// off production's schedule:list entirely. Runs after the 01:30 backup so it
// picks up the same night's dump rather than yesterday's.
if (config('app.env') === 'staging') {
    Schedule::command('staging:refresh-database')
        ->dailyAt('04:00')
        ->name('staging-database-refresh')
        ->withoutOverlapping(120);
}

// =====================================================================
// SCHEDULER HEARTBEAT
// =====================================================================

// Records that the scheduler ran. SystemMonitorService reads this to tell
// a working scheduler from a dead one — without it, a stopped cron is
// silent, and everything scheduled above simply never happens.
Schedule::call(fn () => Cache::forever(SystemMonitorService::HEARTBEAT_CACHE_KEY, now()->toIso8601String()))
    ->everyMinute()
    ->name('scheduler-heartbeat');

// Proves the default-queue workers pick up jobs; read by getQueueStatus() and `/up`.
Schedule::job(new QueueHeartbeat)
    ->everyMinute()
    ->name('queue-heartbeat');

// Unfinished reservation carts expire after config('vusa.reservation_draft_ttl_days') without changes.
Schedule::command('model:prune', ['--model' => [ReservationDraft::class]])
    ->dailyAt('02:30')
    ->name('prune-reservation-drafts');

Schedule::command('model:prune', ['--model' => [ContentEditorDraft::class]])
    ->dailyAt('02:40')
    ->name('prune-content-editor-drafts');

Schedule::command('model:prune', ['--model' => [PendingUpload::class]])
    ->dailyAt('02:45')
    ->name('prune-pending-uploads');

// Daily rep outcome metrics, so the Sistema page has a real history (incl. active reps, which keep none).
Schedule::command('metrics:reps:snapshot')
    ->dailyAt('02:50')
    ->name('rep-metric-snapshot')
    ->withoutOverlapping(10);

Schedule::command('duties:check-ex-officio')
    ->dailyAt('04:00')
    ->name('check-ex-officio-integrity')
    ->withoutOverlapping(30);
