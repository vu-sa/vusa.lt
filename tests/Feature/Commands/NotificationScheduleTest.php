<?php

use Illuminate\Console\Scheduling\Schedule;

test('the early morning maintenance runs after the backup outside the Vilnius clock-change hour', function (): void {
    $expressions = collect(app(Schedule::class)->events())->pluck('expression', 'description');

    expect($expressions->only([
        'database-backup',
        'sync-fileable-files',
        'check-knowledge-source-urls',
        'refresh-institution-activity-status',
        'clean-activity-log',
        'prune-reservation-drafts',
        'prune-content-editor-drafts',
        'prune-pending-uploads',
        'rep-metric-snapshot',
    ])->all())->toMatchArray([
        'database-backup' => '30 1 * * *',
        'sync-fileable-files' => '15 2 * * 1',
        'check-knowledge-source-urls' => '30 2 * * *',
        'refresh-institution-activity-status' => '30 2 * * *',
        'clean-activity-log' => '30 2 * * 0',
        'prune-reservation-drafts' => '30 2 * * *',
        'prune-content-editor-drafts' => '40 2 * * *',
        'prune-pending-uploads' => '45 2 * * *',
        'rep-metric-snapshot' => '50 2 * * *',
    ]);
});
