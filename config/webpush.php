<?php

use NotificationChannels\WebPush\PushSubscription;

$pushDisabled = env('APP_ENV') === 'staging' && ! env('STAGING_PUSH_ENABLED', false);

return [

    /** Browser push services a subscription may point to: Chrome, Firefox, Safari and Edge. */
    'endpoint_hosts' => [
        'fcm.googleapis.com',
        'jmt17.google.com',
        '*.push.services.mozilla.com',
        '*.push.apple.com',
        '*.notify.windows.com',
    ],

    /**
     * These are the keys for authentication (VAPID).
     * These keys must be safely stored and should not change.
     */
    'vapid' => [
        'subject' => $pushDisabled ? null : env('VAPID_SUBJECT'),
        'public_key' => $pushDisabled ? null : env('VAPID_PUBLIC_KEY'),
        'private_key' => $pushDisabled ? null : env('VAPID_PRIVATE_KEY'),
        'pem_file' => $pushDisabled ? null : env('VAPID_PEM_FILE'),
    ],

    /**
     * This is model that will be used to for push subscriptions.
     */
    'model' => PushSubscription::class,

    /**
     * This is the name of the table that will be created by the migration and
     * used by the PushSubscription model shipped with this package.
     */
    'table_name' => env('WEBPUSH_DB_TABLE', 'push_subscriptions'),

    /**
     * This is the database connection that will be used by the migration and
     * the PushSubscription model shipped with this package.
     */
    'database_connection' => env('WEBPUSH_DB_CONNECTION', env('DB_CONNECTION', 'mysql')),

    /**
     * The Guzzle client options used by Minishlink\WebPush.
     */
    'client_options' => [],

    /**
     * The automatic padding in bytes used by Minishlink\WebPush.
     * Set to false to support Firefox Android with v1 endpoint.
     */
    'automatic_padding' => env('WEBPUSH_AUTOMATIC_PADDING', true),

];
