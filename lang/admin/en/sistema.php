<?php

return [
    'overview' => [
        'title' => 'Overview',
        'new_requests' => 'New support requests',
        'new_requests_empty' => 'no new requests',
        'status' => 'System status',
        'status_ok' => 'everything is running',
        'status_problem' => ':check — :status',
        'status_link' => 'Full status',
        'checks' => [
            'redis' => 'Redis',
            'database' => 'Database',
            'cache' => 'Cache',
            'typesense' => 'Search',
            'scheduler' => 'Scheduler',
            'queue' => 'Queue',
            'background_work' => 'Background work',
            'digest' => 'Digest emails',
            'mail' => 'Mail',
            'external_sites' => 'Other systems',
            'key_expiry' => 'Key expiry',
        ],
        'statuses' => [
            'warning' => 'warning',
            'error' => 'error',
        ],
        'queued_mail' => 'Emails in the queue',
        'future_duty_holders' => 'People with upcoming duties',
    ],
    'status' => [
        'database_check_failed' => 'The database health check failed.',
    ],
    'background' => [
        'title' => 'Background work',
        'long_running_queue' => 'Long-running queue',
        'problems' => ':count task needs attention|:count tasks need attention',
        'failed_jobs' => 'Failed jobs',
        'last_backup' => 'Last backup',
        'last_success' => 'Last succeeded',
        'never' => 'Not yet',
        'show_error' => 'Show error',
        'states' => [
            'failing' => 'Failed',
            'skipped' => 'Skipped',
            'late' => 'Late',
        ],
    ],
    'external_sites' => [
        'open' => 'Open UptimeRobot',
        'uptime' => 'Uptime, 30 days',
        'last_outage' => 'Last outage',
        'unavailable' => 'UptimeRobot data could not be loaded.',
        'last_data' => 'Last data: :date',
    ],
    'key_expiry' => [
        'expired' => 'At least one key has expired.',
        'expiring' => 'At least one key is about to expire.',
        'missing' => 'A key has no expiry date set.',
        'days_left' => ':date (:days d. left)',
        'expired_on' => ':date (expired)',
        'no_date' => 'no date set',
        'manage' => 'Manage dates',
    ],
    'maintenance' => [
        'title' => 'Maintenance',
        'lead' => 'Actions that would otherwise need a server shell. Each one is recorded in the activity log.',
        'run' => 'Run',
        'queued_hint' => 'Runs in the background',
        'disruptive_hint' => 'Briefly affects users',
        'confirm_title' => 'Run “:action”?',
        'runs' => [
            'title' => 'Maintenance runs',
            'count' => ':completed / :total',
            'failed_count' => 'Failed checks: :count',
            'states' => [
                'queued' => 'Queued',
                'running' => 'Running',
                'completed' => 'Completed',
                'interrupted' => 'Interrupted',
            ],
            'stages' => [
                'collections' => 'Search collections',
                'search_settings' => 'Applying search settings',
                'public_search' => 'Public search',
                'documents' => 'SharePoint document checks',
            ],
        ],
        'actions' => [
            'refresh-public-content' => [
                'label' => 'Refresh public content cache',
                'description' => 'Clears the cache for news, pages, menus, banners, the calendar and other public data. Use it when changes do not show on the site.',
            ],
            'clear-application-cache' => [
                'label' => 'Clear the whole cache',
                'description' => 'Clears the entire application cache. Sessions survive, but the first pages load slower for a while.',
            ],
            'restart-queue-workers' => [
                'label' => 'Restart queue workers',
                'description' => 'Tells background workers to finish their current job and restart. Use it when jobs are stuck.',
            ],
            'send-test-mail' => [
                'label' => 'Send a test email',
                'description' => 'Sends an email to your address to check the mail settings.',
            ],
            'sync-public-search' => [
                'label' => 'Sync public search',
                'description' => 'Updates news, pages and contacts in public search to match their current status.',
            ],
            'refresh-institution-activity' => [
                'label' => 'Refresh institution activity',
                'description' => 'Recalculates institution activity status in admin search.',
            ],
            'sync-sharepoint-documents' => [
                'label' => 'Sync SharePoint documents',
                'description' => 'Checks public links for the next group of stale SharePoint documents.',
            ],
            'reindex-search' => [
                'label' => 'Reindex all search',
                'description' => 'Updates Typesense collections and search documents. Search may briefly return incomplete results.',
            ],
        ],
    ],
];
