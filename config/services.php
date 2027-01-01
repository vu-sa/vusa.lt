<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'microsoft' => [
        'client_id' => env('MICROSOFT_CLIENT_ID'),
        'client_secret' => env('MICROSOFT_CLIENT_SECRET'),
        'redirect' => env('MICROSOFT_REDIRECT_URI', rtrim((string) env('APP_URL'), '/').'/auth/microsoft/callback'),
        'logout_redirect' => env('MICROSOFT_POST_LOGOUT_REDIRECT_URI', rtrim((string) env('APP_URL'), '/').'/login'),
        'tenant' => env('MICROSOFT_TENANT_ID', 'common'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    /*
     * Self-hosted Umami analytics. The tracker script tag is rendered server-side in
     * app.blade.php, so these are plain (non-VITE_) env values: changing them needs no
     * frontend rebuild. An empty 'website_id' disables tracking entirely (staging, CI).
     */
    'umami' => [
        'script_url' => env('UMAMI_SCRIPT_URL'),
        'website_id' => env('APP_ENV') === 'staging' ? null : env('UMAMI_WEBSITE_ID'),

        /*
         * Server-to-server API access, used by UmamiClient for the admin dashboard.
         * Point this at loopback rather than the public URL: it avoids a hairpin through
         * nginx and keeps working if the public vhost is down. It must include Umami's
         * BASE_PATH when one was baked in at build time (production: /analytics).
         */
        'api_url' => env('UMAMI_API_URL'),
        'username' => env('UMAMI_USERNAME'),
        'password' => env('UMAMI_PASSWORD'),

        /*
         * The date tracking started. Content published before this has views we simply do
         * not have, so the UI says so instead of implying the numbers are lifetime totals.
         */
        'data_since' => env('UMAMI_DATA_SINCE', '2026-07-26'),
    ],

    /*
     * The external monitor, shown read-only on Sistemos būsena (UptimeRobotClient). Use the
     * account's read-only API key: the main key can edit and delete monitors.
     */
    'uptimerobot' => [
        'api_key' => env('APP_ENV') === 'staging' ? null : env('UPTIMEROBOT_API_KEY'),
        'dashboard_url' => env('UPTIMEROBOT_DASHBOARD_URL', 'https://dashboard.uptimerobot.com/monitors'),
    ],

    'carto' => [
        'api_key' => env('CARTO_API_KEY'),
    ],

    /*
     * Mailman 3 on konf.vusa.lt ("konferencijos"). The core REST API and HyperKitty's archive
     * API sit behind an HTTPS proxy on konf that only admits the production server. Staging
     * must keep MAILMAN_ENABLED false (StagingIsolationService) — it shares production's IP.
     */
    'mailman' => [
        'enabled' => (bool) env('MAILMAN_ENABLED', false),
        'api_url' => env('MAILMAN_API_URL'),
        'username' => env('MAILMAN_USERNAME'),
        'password' => env('MAILMAN_PASSWORD'),
        'domain' => env('MAILMAN_DOMAIN', 'konf.vusa.lt'),
        'archives_url' => env('MAILMAN_ARCHIVES_URL'),
        'archives_public_url' => env('MAILMAN_ARCHIVES_PUBLIC_URL'),
        'archives_username' => env('MAILMAN_ARCHIVES_USERNAME'),
        'archives_password' => env('MAILMAN_ARCHIVES_PASSWORD'),
    ],

    /*
     * LimeSurvey 7 RemoteControl 2 (JSON-RPC). `url` is how the app reaches it, `public_url` is
     * what respondents open. Staging must keep LIMESURVEY_ENABLED false (StagingIsolationService).
     */
    'limesurvey' => [
        'enabled' => (bool) env('LIMESURVEY_ENABLED', false),
        'url' => env('LIMESURVEY_URL'),
        'public_url' => env('LIMESURVEY_PUBLIC_URL'),
        'username' => env('LIMESURVEY_RPC_USER'),
        'password' => env('LIMESURVEY_RPC_PASSWORD'),
        'theme' => env('LIMESURVEY_THEME', 'vusa'),
        // Below this many completed responses an anonymous survey shows no answers.
        'minimum_responses' => 5,
    ],

];
