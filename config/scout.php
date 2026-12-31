<?php

use App\Models\Calendar;
use App\Models\Document;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\News;
use App\Models\Page;
use App\Models\Pivots\AgendaItem;
use App\Models\PublicInstitution;
use App\Models\PublicMeeting;
use App\Models\PublicNews;
use App\Models\PublicPage;
use App\Models\User;

$settings = [

    /*
    |--------------------------------------------------------------------------
    | Default Search Engine
    |--------------------------------------------------------------------------
    |
    | This option controls the default search connection that gets used while
    | using Laravel Scout. This connection is used when syncing all models
    | to the search service. You should adjust this based on your needs.
    |
    | Supported: "algolia", "meilisearch", "database", "collection", "null"
    |
    */

    'driver' => env('SCOUT_DRIVER', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Index Prefix
    |--------------------------------------------------------------------------
    |
    | Here you may specify a prefix that will be applied to all search index
    | names used by Scout. This prefix may be useful if you have multiple
    | "tenants" or applications sharing the same search infrastructure.
    |
    */

    'prefix' => env('APP_ENV') === 'staging' ? 'staging_' : env('SCOUT_PREFIX', ''),

    /*
    |--------------------------------------------------------------------------
    | Queue Data Syncing
    |--------------------------------------------------------------------------
    |
    | This option allows you to control if the operations that sync your data
    | with your search engines are queued. When this is set to "true" then
    | all automatic data syncing will get queued for better performance.
    |
    */

    'queue' => env('SCOUT_QUEUE', true),

    /*
    |--------------------------------------------------------------------------
    | Database Transactions
    |--------------------------------------------------------------------------
    |
    | This configuration option determines if your data will only be synced
    | with your search indexes after every open database transaction has
    | been committed, thus preventing any discarded data from syncing.
    |
    */

    'after_commit' => false,

    /*
    |--------------------------------------------------------------------------
    | Chunk Sizes
    |--------------------------------------------------------------------------
    |
    | These options allow you to control the maximum chunk size when you are
    | mass importing data into the search engine. This allows you to fine
    | tune each of these chunk sizes based on the power of the servers.
    |
    */

    'chunk' => [
        'searchable' => 500,
        'unsearchable' => 500,
    ],

    /*
    |--------------------------------------------------------------------------
    | Soft Deletes
    |--------------------------------------------------------------------------
    |
    | This option allows to control whether to keep soft deleted records in
    | the search indexes. Maintaining soft deleted records can be useful
    | if your application still needs to search for the records later.
    |
    */

    'soft_delete' => false,

    /*
    |--------------------------------------------------------------------------
    | Identify User
    |--------------------------------------------------------------------------
    |
    | This option allows you to control whether to notify the search engine
    | of the user performing the search. This is sometimes useful if the
    | engine supports any analytics based on this application's users.
    |
    | Supported engines: "algolia"
    |
    */

    'identify' => env('SCOUT_IDENTIFY', false),

    /*
    |--------------------------------------------------------------------------
    | Typesense Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your Typesense settings. Typesense is an open
    | source search engine that provides fast, typo-tolerant search.
    |
    | For production, ensure you:
    | 1. Set a strong TYPESENSE_API_KEY
    | 2. Configure TYPESENSE_SEARCH_ONLY_KEY for frontend use
    | 3. Use HTTPS protocol for external connections
    | 4. Review collection schemas for your content types
    |
    */

    'typesense' => [
        'search-profile-version' => (int) env('TYPESENSE_SEARCH_PROFILE_VERSION', 2),
        'client-settings' => [
            'api_key' => env('TYPESENSE_API_KEY'),
            'search_only_key' => env('TYPESENSE_SEARCH_ONLY_KEY'),
            // Admin search key - used for generating scoped keys for admin collections
            // Should NEVER be exposed directly to frontend
            'admin_search_key' => env('TYPESENSE_ADMIN_SEARCH_KEY'),
            'nodes' => [
                [
                    'host' => env('TYPESENSE_HOST', 'localhost'),
                    'port' => env('TYPESENSE_PORT', '8108'),
                    'path' => env('TYPESENSE_PATH', ''),
                    'protocol' => env('TYPESENSE_PROTOCOL', 'http'),
                ],
            ],
            'nearest_node' => [
                'host' => env('TYPESENSE_HOST', 'localhost'),
                'port' => env('TYPESENSE_PORT', '8108'),
                'path' => env('TYPESENSE_PATH', ''),
                'protocol' => env('TYPESENSE_PROTOCOL', 'http'),
            ],
            'connection_timeout_seconds' => env('TYPESENSE_CONNECTION_TIMEOUT_SECONDS', 2),
            'healthcheck_interval_seconds' => env('TYPESENSE_HEALTHCHECK_INTERVAL_SECONDS', 30),
            'num_retries' => env('TYPESENSE_NUM_RETRIES', 1),
            'retry_interval_seconds' => env('TYPESENSE_RETRY_INTERVAL_SECONDS', 1),
        ],

        /*
        |--------------------------------------------------------------------------
        | Public (browser) node
        |--------------------------------------------------------------------------
        |
        | The browser has to reach Typesense over the public internet, but the server
        | does not — and should not. Indexing through a public, rate-limited reverse
        | proxy is slow, gets throttled, and sends the admin API key out and back.
        |
        | Set TYPESENSE_HOST to the internal address (127.0.0.1) and these to the
        | public one. When unset, the frontend falls back to the client node, so
        | existing deployments keep working unchanged.
        |
        */
        'public-node' => [
            'host' => env('TYPESENSE_PUBLIC_HOST'),
            'port' => env('TYPESENSE_PUBLIC_PORT'),
            'protocol' => env('TYPESENSE_PUBLIC_PROTOCOL'),
        ],
        /*
        |--------------------------------------------------------------------------
        | Model-specific Typesense Configurations
        |--------------------------------------------------------------------------
        |
        | Define collection schemas and search parameters for each searchable model.
        | Only public, published content should be indexed for security.
        |
        | Schema fields:
        | - name: Field name in Typesense
        | - type: Data type (string, int32, int64, bool, auto)
        | - facet: Enable faceted search (true/false)
        | - optional: Allow missing values (true/false)
        | - sort: Enable sorting on this field (true/false)
        |
        */
        'model-settings' => [

            // News Articles - Admin index: everything non-trashed, drafts and
            // scheduled articles included. See PublicNews below for the public index.
            News::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'title', 'type' => 'string', 'infix' => true],
                        ['name' => 'short', 'type' => 'string', 'optional' => true, 'infix' => true],
                        ['name' => 'permalink', 'type' => 'string', 'optional' => true],
                        ['name' => 'image', 'type' => 'string', 'optional' => true],
                        ['name' => 'image_display_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'image_srcset', 'type' => 'string', 'optional' => true],
                        ['name' => 'image_width', 'type' => 'int32', 'optional' => true],
                        ['name' => 'image_height', 'type' => 'int32', 'optional' => true],
                        ['name' => 'image_focal_point', 'type' => 'string', 'optional' => true],
                        ['name' => 'publish_time', 'type' => 'int64'],
                        ['name' => 'lang', 'type' => 'string', 'facet' => true],
                        ['name' => 'tenant_id', 'type' => 'int32', 'facet' => true],
                        ['name' => 'tenant_ids', 'type' => 'int32[]', 'facet' => true],
                        ['name' => 'tenant_name', 'type' => 'string', 'facet' => true],
                        ['name' => 'tenant_shortname', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'tag_names', 'type' => 'string[]', 'facet' => true, 'optional' => true],
                        ['name' => 'year', 'type' => 'int32', 'facet' => true, 'optional' => true],
                        ['name' => 'important', 'type' => 'bool', 'facet' => true, 'optional' => true],
                        ['name' => 'draft', 'type' => 'bool', 'facet' => true],
                        ['name' => 'created_at', 'type' => 'int64', 'sort' => true],
                        ['name' => 'updated_at', 'type' => 'int64', 'optional' => true, 'sort' => true],
                    ],
                    'default_sorting_field' => 'publish_time',
                    'enable_nested_fields' => false,
                ],
                'search-parameters' => [
                    'query_by' => 'title,short,tenant_name,tenant_shortname,tag_names',
                    'query_by_weights' => '127,16,6,6,24',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],

            // Static Pages - Admin index: everything non-trashed, inactive pages
            // included. See PublicPage below for the public index.
            Page::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'title', 'type' => 'string', 'infix' => true, 'sort' => true],
                        ['name' => 'permalink', 'type' => 'string', 'optional' => true],
                        ['name' => 'meta_description', 'type' => 'string', 'optional' => true, 'infix' => true],
                        ['name' => 'lang', 'type' => 'string', 'facet' => true],
                        ['name' => 'tenant_id', 'type' => 'int32', 'facet' => true],
                        ['name' => 'tenant_ids', 'type' => 'int32[]', 'facet' => true],
                        ['name' => 'tenant_name', 'type' => 'string', 'facet' => true],
                        ['name' => 'tenant_shortname', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'tag_names', 'type' => 'string[]', 'facet' => true, 'optional' => true],
                        ['name' => 'is_active', 'type' => 'bool', 'facet' => true],
                        ['name' => 'created_at', 'type' => 'int64', 'sort' => true],
                        ['name' => 'updated_at', 'type' => 'int64', 'optional' => true, 'sort' => true],
                    ],
                    'default_sorting_field' => 'created_at',
                    'enable_nested_fields' => false,
                ],
                'search-parameters' => [
                    'query_by' => 'title,meta_description,tag_names',
                    'query_by_weights' => '127,16,24',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],

            // Public News - Only published, non-draft articles. Field shape mirrors
            // News::class above minus the admin-only `draft` facet.
            PublicNews::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'public_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'title', 'type' => 'string', 'infix' => true],
                        ['name' => 'short', 'type' => 'string', 'optional' => true, 'infix' => true],
                        ['name' => 'permalink', 'type' => 'string', 'optional' => true],
                        ['name' => 'image', 'type' => 'string', 'optional' => true],
                        ['name' => 'image_display_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'image_srcset', 'type' => 'string', 'optional' => true],
                        ['name' => 'image_width', 'type' => 'int32', 'optional' => true],
                        ['name' => 'image_height', 'type' => 'int32', 'optional' => true],
                        ['name' => 'image_focal_point', 'type' => 'string', 'optional' => true],
                        ['name' => 'publish_time', 'type' => 'int64'],
                        ['name' => 'lang', 'type' => 'string', 'facet' => true],
                        ['name' => 'tenant_id', 'type' => 'int32', 'facet' => true],
                        ['name' => 'tenant_ids', 'type' => 'int32[]', 'facet' => true],
                        ['name' => 'tenant_name', 'type' => 'string', 'facet' => true],
                        ['name' => 'tenant_shortname', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'tag_names', 'type' => 'string[]', 'facet' => true, 'optional' => true],
                        ['name' => 'year', 'type' => 'int32', 'facet' => true, 'optional' => true],
                        ['name' => 'important', 'type' => 'bool', 'facet' => true, 'optional' => true],
                        ['name' => 'created_at', 'type' => 'int64'],
                    ],
                    'default_sorting_field' => 'publish_time',
                    'enable_nested_fields' => false,
                ],
                'search-parameters' => [
                    'query_by' => 'title,short,tenant_name,tenant_shortname,tag_names',
                    'query_by_weights' => '127,16,6,6,24',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],

            // Public Pages - Only active, published pages. Admin-only fields are omitted.
            PublicPage::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'public_url', 'type' => 'string', 'optional' => true, 'index' => false],
                        ['name' => 'title', 'type' => 'string', 'infix' => true],
                        ['name' => 'permalink', 'type' => 'string', 'optional' => true],
                        ['name' => 'meta_description', 'type' => 'string', 'optional' => true, 'infix' => true],
                        ['name' => 'lang', 'type' => 'string', 'facet' => true],
                        ['name' => 'tenant_id', 'type' => 'int32', 'facet' => true],
                        ['name' => 'tenant_ids', 'type' => 'int32[]', 'facet' => true],
                        ['name' => 'tenant_name', 'type' => 'string', 'facet' => true],
                        ['name' => 'tag_names', 'type' => 'string[]', 'facet' => true, 'optional' => true],
                        ['name' => 'created_at', 'type' => 'int64'],
                    ],
                    'default_sorting_field' => 'created_at',
                    'enable_nested_fields' => false,
                ],
                'search-parameters' => [
                    'query_by' => 'title,meta_description,tag_names',
                    'query_by_weights' => '127,16,24',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],

            // Calendar Events - Only public events with multilingual support
            Calendar::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'title', 'type' => 'string', 'infix' => true],
                        ['name' => 'title_lt', 'type' => 'string', 'locale' => 'lt', 'optional' => true, 'infix' => true],
                        ['name' => 'title_en', 'type' => 'string', 'locale' => 'en', 'optional' => true, 'infix' => true],
                        ['name' => 'description', 'type' => 'string', 'optional' => true, 'infix' => true],
                        ['name' => 'date', 'type' => 'int64', 'sort' => true],
                        ['name' => 'end_date', 'type' => 'int64', 'optional' => true],
                        ['name' => 'ends_at', 'type' => 'int64'],
                        ['name' => 'year', 'type' => 'int32', 'facet' => true, 'optional' => true],
                        ['name' => 'lang', 'type' => 'string', 'facet' => true],
                        ['name' => 'tenant_id', 'type' => 'int32', 'facet' => true],
                        ['name' => 'tenant_ids', 'type' => 'int32[]', 'facet' => true],
                        ['name' => 'tenant_name', 'type' => 'string', 'facet' => true],
                        ['name' => 'tenant_shortname', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'event_type_id', 'type' => 'int32', 'facet' => true, 'optional' => true],
                        ['name' => 'event_type_name', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'tag_names', 'type' => 'string[]', 'facet' => true, 'optional' => true],
                        ['name' => 'location', 'type' => 'string', 'optional' => true, 'infix' => true],
                        ['name' => 'is_all_day', 'type' => 'bool', 'optional' => true],
                        ['name' => 'is_remote', 'type' => 'bool', 'facet' => true, 'optional' => true],
                        ['name' => 'is_international', 'type' => 'bool', 'facet' => true, 'optional' => true],
                        ['name' => 'main_image_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'main_image_display_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'main_image_srcset', 'type' => 'string', 'optional' => true],
                        ['name' => 'main_image_width', 'type' => 'int32', 'optional' => true],
                        ['name' => 'main_image_height', 'type' => 'int32', 'optional' => true],
                        ['name' => 'main_image_focal_point', 'type' => 'string', 'optional' => true],
                        ['name' => 'facebook_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'cto_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'public_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'created_at', 'type' => 'int64'],
                    ],
                    'default_sorting_field' => 'date',
                    'enable_nested_fields' => false,
                ],
                'search-parameters' => [
                    'query_by' => 'title,title_lt,title_en,description,location,tag_names',
                    'query_by_weights' => '127,127,127,12,8,24',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],

            // Documents - Only public documents with metadata
            Document::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'title', 'type' => 'string', 'infix' => true, 'sort' => true],
                        ['name' => 'summary', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'name', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'language', 'type' => 'string', 'facet' => true, 'optional' => true, 'sort' => true],
                        ['name' => 'content_type', 'type' => 'string', 'infix' => true, 'facet' => true, 'optional' => true, 'sort' => true],
                        ['name' => 'institution_name_lt', 'type' => 'string', 'facet' => true, 'optional' => true, 'sort' => true],
                        ['name' => 'institution_name_en', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'tenant_shortname', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'institution_id', 'type' => 'string', 'optional' => true],
                        ['name' => 'document_date', 'type' => 'int64', 'facet' => true, 'sort' => true, 'optional' => true],
                        ['name' => 'document_year', 'type' => 'string', 'infix' => true, 'facet' => true, 'optional' => true],
                        ['name' => 'document_date_formatted', 'type' => 'string', 'optional' => true, 'infix' => true],
                        ['name' => 'is_in_effect', 'type' => 'bool', 'facet' => true, 'optional' => true],
                        ['name' => 'anonymous_url', 'type' => 'string'],
                        ['name' => 'share_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'link_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'calendar_event_id', 'type' => 'int64', 'optional' => true],
                        ['name' => 'calendar_event_public_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'is_active', 'type' => 'bool', 'facet' => true],
                        ['name' => 'has_thumbnail', 'type' => 'bool', 'optional' => true, 'index' => false],
                        // Enhanced faceting fields (produced by Document::toSearchableArray)
                        ['name' => 'content_type_category', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'language_code', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'sync_status', 'type' => 'string', 'sort' => true, 'optional' => true],
                        ['name' => 'checked_at', 'type' => 'int64', 'optional' => true, 'sort' => true],
                        ['name' => 'created_at', 'type' => 'int64', 'sort' => true],
                        ['name' => 'updated_at', 'type' => 'int64', 'optional' => true, 'sort' => true],
                    ],
                    'default_sorting_field' => 'created_at',
                    'enable_nested_fields' => false,
                ],
                'search-parameters' => [
                    'query_by' => 'title,summary,content_type,institution_name_lt,institution_name_en,document_year,document_date_formatted',
                    'query_by_weights' => '127,16,12,6,6,80,80',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],

            // Public Meetings - Transparency for student representation work
            PublicMeeting::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'title', 'type' => 'string', 'infix' => true, 'sort' => true],
                        ['name' => 'description', 'type' => 'string', 'optional' => true, 'infix' => true],
                        ['name' => 'start_time', 'type' => 'int64', 'sort' => true],
                        ['name' => 'start_time_formatted', 'type' => 'string', 'optional' => true],
                        ['name' => 'year', 'type' => 'int32', 'facet' => true],
                        ['name' => 'month', 'type' => 'int32', 'facet' => true],

                        ['name' => 'institution_id', 'type' => 'string', 'optional' => true],
                        ['name' => 'institution_name_lt', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'institution_name_en', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'tenant_shortname', 'type' => 'string', 'facet' => true, 'optional' => true],

                        ['name' => 'institution_type_id', 'type' => 'int32', 'facet' => true, 'optional' => true],
                        ['name' => 'institution_type_title', 'type' => 'string', 'facet' => true, 'optional' => true],

                        ['name' => 'agenda_items_count', 'type' => 'int32', 'sort' => true],

                        ['name' => 'vote_matches', 'type' => 'int32'],
                        ['name' => 'vote_mismatches', 'type' => 'int32'],
                        ['name' => 'incomplete_vote_data', 'type' => 'int32'],
                        ['name' => 'vote_alignment_status', 'type' => 'string', 'facet' => true],
                        ['name' => 'outcome_mixed', 'type' => 'int32', 'optional' => true, 'index' => false],
                        ['name' => 'outcome_neutral', 'type' => 'int32', 'optional' => true, 'index' => false],
                        ['name' => 'is_recent', 'type' => 'bool', 'facet' => true],

                        ['name' => 'created_at', 'type' => 'int64'],
                    ],
                    'default_sorting_field' => 'start_time',
                    'enable_nested_fields' => false,
                ],
                'search-parameters' => [
                    'query_by' => 'title,description,institution_name_lt,institution_name_en',
                    'query_by_weights' => '127,12,6,6',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],

            // Public Institutions - For contacts search
            PublicInstitution::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'title', 'type' => 'string', 'infix' => true, 'sort' => true],
                        ['name' => 'name_lt', 'type' => 'string', 'infix' => true, 'sort' => true],
                        ['name' => 'name_en', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'short_name_lt', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'short_name_en', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'alias', 'type' => 'string', 'infix' => true, 'optional' => true],

                        ['name' => 'email', 'type' => 'string', 'optional' => true],
                        ['name' => 'phone', 'type' => 'string', 'optional' => true],
                        ['name' => 'website', 'type' => 'string', 'optional' => true],
                        ['name' => 'address_lt', 'type' => 'string', 'optional' => true],
                        ['name' => 'address_en', 'type' => 'string', 'optional' => true],
                        ['name' => 'description_lt', 'type' => 'string', 'optional' => true, 'index' => false],
                        ['name' => 'description_en', 'type' => 'string', 'optional' => true, 'index' => false],

                        ['name' => 'image_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'image_display_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'image_srcset', 'type' => 'string', 'optional' => true],
                        ['name' => 'image_width', 'type' => 'int32', 'optional' => true],
                        ['name' => 'image_height', 'type' => 'int32', 'optional' => true],
                        ['name' => 'image_focal_point', 'type' => 'string', 'optional' => true],
                        ['name' => 'logo_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'has_logo', 'type' => 'bool', 'sort' => true],
                        ['name' => 'facebook_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'instagram_url', 'type' => 'string', 'optional' => true],

                        ['name' => 'tenant_id', 'type' => 'int32', 'optional' => true],
                        ['name' => 'tenant_shortname', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'tenant_alias', 'type' => 'string', 'optional' => true],
                        ['name' => 'tenant_type', 'type' => 'string', 'optional' => true],

                        ['name' => 'type_ids', 'type' => 'int32[]', 'optional' => true],
                        ['name' => 'type_slugs', 'type' => 'string[]', 'facet' => true, 'optional' => true],
                        ['name' => 'type_titles_lt', 'type' => 'string[]', 'optional' => true],
                        ['name' => 'type_titles_en', 'type' => 'string[]', 'optional' => true],

                        ['name' => 'display_priority', 'type' => 'int32', 'sort' => true],
                        ['name' => 'duties_count', 'type' => 'int32', 'sort' => true],
                        ['name' => 'has_contacts', 'type' => 'bool', 'facet' => true],
                        ['name' => 'is_student_representation', 'type' => 'bool', 'facet' => true, 'optional' => true],
                        ['name' => 'contacts', 'type' => 'object[]', 'optional' => true],
                        ['name' => 'current_user_names', 'type' => 'string[]', 'optional' => true, 'infix' => true],

                        ['name' => 'created_at', 'type' => 'int64'],
                        ['name' => 'updated_at', 'type' => 'int64', 'sort' => true],
                    ],
                    'default_sorting_field' => 'updated_at',
                    'enable_nested_fields' => true,
                ],
                'search-parameters' => [
                    'query_by' => 'title,name_lt,name_en,short_name_lt,short_name_en,alias,current_user_names',
                    'query_by_weights' => '127,127,127,110,110,100,6',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],

            // Institution - Admin search with tenant-based access
            Institution::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'name_lt', 'type' => 'string', 'infix' => true, 'sort' => true],
                        ['name' => 'name_en', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'short_name_lt', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'short_name_en', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'alias', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'email', 'type' => 'string', 'optional' => true],
                        ['name' => 'tenant_id', 'type' => 'int32', 'facet' => true, 'optional' => true],
                        ['name' => 'tenant_ids', 'type' => 'int32[]', 'facet' => true, 'optional' => true],
                        ['name' => 'tenant_shortname', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'type_titles', 'type' => 'string[]', 'facet' => true, 'optional' => true],
                        ['name' => 'type_titles_lt', 'type' => 'string[]', 'optional' => true],
                        ['name' => 'type_titles_en', 'type' => 'string[]', 'optional' => true],
                        // Self-referential institution_ids for .own permission filtering
                        ['name' => 'institution_ids', 'type' => 'string[]', 'facet' => true],
                        // Refreshed nightly (institutions:refresh-activity-status) and on meeting/check-in changes
                        ['name' => 'activity_status', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'members_total', 'type' => 'int32', 'optional' => true, 'index' => false],
                        ['name' => 'updated_at', 'type' => 'int64', 'optional' => true, 'sort' => true],
                        // Transitional(archive): remove is_active fields when the admin search client uses is_archived.
                        ['name' => 'is_active', 'type' => 'bool', 'facet' => true],
                        ['name' => 'is_archived', 'type' => 'bool', 'facet' => true],
                        ['name' => 'is_public', 'type' => 'bool', 'facet' => true],
                        ['name' => 'type_ids', 'type' => 'int32[]', 'optional' => true],
                        // Linked members and duties for discoverability
                        ['name' => 'current_user_names', 'type' => 'string[]', 'optional' => true],
                        ['name' => 'duty_names', 'type' => 'string[]', 'optional' => true],
                        ['name' => 'created_at', 'type' => 'int64'],
                    ],
                    'default_sorting_field' => 'created_at',
                    'enable_nested_fields' => false,
                ],
                'search-parameters' => [
                    'query_by' => 'name_lt,name_en,short_name_lt,short_name_en,alias,email,current_user_names,duty_names',
                    'query_by_weights' => '127,127,110,110,100,110,6,6',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | Admin Collections - Require scoped API keys for tenant-based access
            |--------------------------------------------------------------------------
            |
            | These collections are indexed for admin search with tenant_ids field
            | for filtering. Access is controlled via TypesenseScopedKeyService which
            | generates API keys with embedded filter_by clauses based on user permissions.
            |
            */

            // Meetings - All meetings for authorized admin users (scoped by tenant_ids)
            Meeting::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'title', 'type' => 'string', 'infix' => true, 'sort' => true],
                        ['name' => 'description', 'type' => 'string', 'optional' => true, 'infix' => true],
                        ['name' => 'start_time', 'type' => 'int64', 'sort' => true],
                        ['name' => 'start_time_formatted', 'type' => 'string', 'optional' => true],
                        ['name' => 'year', 'type' => 'int32', 'facet' => true],
                        ['name' => 'month', 'type' => 'int32', 'facet' => true],

                        // Tenant filtering (CRITICAL for scoped API keys)
                        ['name' => 'tenant_ids', 'type' => 'int32[]', 'facet' => true],
                        ['name' => 'tenant_shortnames', 'type' => 'string[]', 'facet' => true],

                        // Institution info
                        ['name' => 'institution_id', 'type' => 'string', 'optional' => true],
                        ['name' => 'institution_name_lt', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'institution_name_en', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'institution_ids', 'type' => 'string[]', 'facet' => true], // ULIDs for .own scope filtering
                        ['name' => 'inactive_institution_ids', 'type' => 'string[]', 'optional' => true],
                        ['name' => 'institution_names', 'type' => 'string[]', 'optional' => true, 'infix' => true],

                        // Institution type for faceting
                        ['name' => 'institution_type_id', 'type' => 'int32', 'facet' => true, 'optional' => true],
                        ['name' => 'institution_type_title', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'governance_scope', 'type' => 'string', 'facet' => true, 'optional' => true],

                        // Agenda and vote statistics
                        ['name' => 'agenda_items_count', 'type' => 'int32', 'sort' => true],
                        ['name' => 'vote_matches', 'type' => 'int32'],
                        ['name' => 'vote_mismatches', 'type' => 'int32'],
                        ['name' => 'incomplete_vote_data', 'type' => 'int32'],
                        ['name' => 'vote_alignment_status', 'type' => 'string', 'facet' => true],

                        // Status fields
                        ['name' => 'completion_status', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'institution_type_ids', 'type' => 'int32[]', 'optional' => true],
                        ['name' => 'is_recent', 'type' => 'bool', 'facet' => true],

                        // How the meeting went, excluding private agenda items; display only
                        ['name' => 'outcome_aligned', 'type' => 'int32', 'optional' => true, 'index' => false],
                        ['name' => 'outcome_misaligned', 'type' => 'int32', 'optional' => true, 'index' => false],
                        ['name' => 'outcome_mixed', 'type' => 'int32', 'optional' => true, 'index' => false],
                        ['name' => 'outcome_unknown', 'type' => 'int32', 'optional' => true, 'index' => false],
                        ['name' => 'outcome_positive', 'type' => 'int32', 'optional' => true, 'index' => false],
                        ['name' => 'outcome_negative', 'type' => 'int32', 'optional' => true, 'index' => false],
                        ['name' => 'outcome_neutral', 'type' => 'int32', 'optional' => true, 'index' => false],
                        ['name' => 'outcome_discussed', 'type' => 'int32', 'optional' => true, 'index' => false],
                        ['name' => 'outcome_deferred', 'type' => 'int32', 'optional' => true, 'index' => false],

                        // Representatives attending the meeting
                        ['name' => 'user_names', 'type' => 'string[]', 'optional' => true],

                        ['name' => 'created_at', 'type' => 'int64'],
                        ['name' => 'updated_at', 'type' => 'int64', 'sort' => true],
                    ],
                    'default_sorting_field' => 'start_time',
                    'enable_nested_fields' => false,
                ],
                'search-parameters' => [
                    'query_by' => 'title,description,institution_name_lt,institution_name_en,institution_names,tenant_shortnames,user_names',
                    'query_by_weights' => '127,12,6,6,6,6,6',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],

            // Agenda Items - All agenda items for authorized admin users (scoped by tenant_ids)
            AgendaItem::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'is_private', 'type' => 'bool', 'facet' => true],
                        ['name' => 'title', 'type' => 'string', 'infix' => true, 'sort' => true],
                        ['name' => 'description', 'type' => 'string', 'optional' => true, 'infix' => true],
                        ['name' => 'order', 'type' => 'int32', 'sort' => true],

                        // Decision fields (searchable content)
                        ['name' => 'student_vote', 'type' => 'string', 'optional' => true, 'facet' => true],
                        ['name' => 'decision', 'type' => 'string', 'optional' => true, 'facet' => true],
                        ['name' => 'student_benefit', 'type' => 'string', 'optional' => true, 'infix' => true, 'facet' => true],
                        ['name' => 'brought_by_students', 'type' => 'bool', 'facet' => true],

                        // Tenant filtering (CRITICAL for scoped API keys)
                        ['name' => 'tenant_ids', 'type' => 'int32[]', 'facet' => true],
                        ['name' => 'tenant_shortnames', 'type' => 'string[]', 'facet' => true],

                        // Meeting context
                        ['name' => 'meeting_id', 'type' => 'string'],
                        ['name' => 'meeting_title', 'type' => 'string', 'optional' => true, 'infix' => true],
                        ['name' => 'meeting_start_time', 'type' => 'int64', 'optional' => true, 'sort' => true],
                        ['name' => 'meeting_start_time_formatted', 'type' => 'string', 'optional' => true],
                        ['name' => 'meeting_year', 'type' => 'int32', 'facet' => true, 'optional' => true],
                        ['name' => 'meeting_month', 'type' => 'int32', 'facet' => true, 'optional' => true],

                        // Institution info
                        ['name' => 'institution_id', 'type' => 'string', 'optional' => true],
                        ['name' => 'institution_name_lt', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'institution_name_en', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'institution_ids', 'type' => 'string[]', 'facet' => true], // ULIDs for .own scope filtering
                        ['name' => 'inactive_institution_ids', 'type' => 'string[]', 'optional' => true],
                        ['name' => 'institution_type_ids', 'type' => 'int32[]', 'facet' => true, 'optional' => true],
                        ['name' => 'template', 'type' => 'string', 'facet' => true, 'optional' => true],

                        // Completion indicators
                        ['name' => 'has_student_vote', 'type' => 'bool', 'facet' => true],
                        ['name' => 'has_decision', 'type' => 'bool', 'facet' => true],
                        ['name' => 'has_student_benefit', 'type' => 'bool', 'facet' => true],
                        ['name' => 'is_complete', 'type' => 'bool', 'facet' => true],

                        // Vote alignment
                        ['name' => 'vote_matches', 'type' => 'bool'],
                        ['name' => 'vote_alignment_status', 'type' => 'string', 'facet' => true],
                        ['name' => 'type', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'has_student_position', 'type' => 'bool', 'facet' => true, 'optional' => true],

                        ['name' => 'created_at', 'type' => 'int64', 'sort' => true],
                        ['name' => 'updated_at', 'type' => 'int64', 'sort' => true],
                    ],
                    'default_sorting_field' => 'created_at',
                    'enable_nested_fields' => false,
                ],
                'search-parameters' => [
                    'query_by' => 'title,description,student_benefit,meeting_title,institution_name_lt,institution_name_en',
                    'query_by_weights' => '127,12,12,6,6,6',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],

            // Resources - Reservable resources with tenant-based access
            App\Models\Resource::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'name_lt', 'type' => 'string', 'infix' => true, 'sort' => true],
                        ['name' => 'name_en', 'type' => 'string', 'infix' => true, 'sort' => true, 'optional' => true],
                        ['name' => 'description_lt', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'description_en', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'location', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'capacity', 'type' => 'int32', 'sort' => true, 'optional' => true],
                        ['name' => 'is_reservable', 'type' => 'bool', 'facet' => true],
                        ['name' => 'is_archived', 'type' => 'bool', 'facet' => true],

                        // Tenant filtering (CRITICAL for scoped API keys)
                        ['name' => 'tenant_id', 'type' => 'int32', 'facet' => true, 'optional' => true],
                        ['name' => 'tenant_ids', 'type' => 'int32[]', 'facet' => true],
                        ['name' => 'tenant_shortname', 'type' => 'string', 'facet' => true, 'optional' => true],

                        // Category info
                        ['name' => 'category_id', 'type' => 'int32', 'facet' => true, 'optional' => true],
                        ['name' => 'category_name', 'type' => 'string', 'facet' => true, 'optional' => true],
                        ['name' => 'category_name_lt', 'type' => 'string', 'optional' => true],
                        ['name' => 'category_name_en', 'type' => 'string', 'optional' => true],

                        // Media
                        ['name' => 'image_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'image_display_url', 'type' => 'string', 'optional' => true],
                        ['name' => 'image_srcset', 'type' => 'string', 'optional' => true],
                        ['name' => 'image_width', 'type' => 'int32', 'optional' => true],
                        ['name' => 'image_height', 'type' => 'int32', 'optional' => true],
                        ['name' => 'image_focal_point', 'type' => 'string', 'optional' => true],

                        ['name' => 'created_at', 'type' => 'int64', 'sort' => true],
                        ['name' => 'updated_at', 'type' => 'int64', 'optional' => true, 'sort' => true],
                    ],
                    'default_sorting_field' => 'created_at',
                    'enable_nested_fields' => false,
                ],
                'search-parameters' => [
                    'query_by' => 'name_lt,name_en,description_lt,description_en,location,category_name',
                    'query_by_weights' => '127,127,12,12,8,12',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],

            // Duties - All duty positions for authorized admin users (scoped by tenant_ids,
            // which combines the home tenant with assignable tenants for cross-tenant access)
            Duty::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'name_lt', 'type' => 'string', 'infix' => true, 'sort' => true],
                        ['name' => 'name_en', 'type' => 'string', 'infix' => true, 'sort' => true, 'optional' => true],
                        ['name' => 'email', 'type' => 'string', 'optional' => true],
                        // Inactive duties keep their history but are not offered for new assignments.
                        // Transitional(archive): remove is_active fields when the admin search client uses is_archived.
                        ['name' => 'is_active', 'type' => 'bool', 'facet' => true, 'optional' => true],
                        ['name' => 'institution_is_active', 'type' => 'bool', 'optional' => true],
                        ['name' => 'is_archived', 'type' => 'bool', 'facet' => true],
                        ['name' => 'institution_is_archived', 'type' => 'bool', 'facet' => true],
                        ['name' => 'former_names', 'type' => 'string[]', 'infix' => true, 'optional' => true],

                        // Tenant filtering (CRITICAL for scoped API keys)
                        ['name' => 'tenant_ids', 'type' => 'int32[]', 'facet' => true],
                        // Owning tenant — used to flag cross-tenant ("external") duties
                        ['name' => 'home_tenant_id', 'type' => 'int32', 'facet' => true, 'optional' => true],
                        ['name' => 'tenant_shortname', 'type' => 'string', 'facet' => true, 'optional' => true],

                        // Institution info
                        ['name' => 'institution_id', 'type' => 'string', 'optional' => true],
                        ['name' => 'institution_name_lt', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'institution_name_en', 'type' => 'string', 'infix' => true, 'optional' => true],

                        // Facets
                        ['name' => 'type_titles', 'type' => 'string[]', 'facet' => true, 'optional' => true],
                        ['name' => 'type_titles_lt', 'type' => 'string[]', 'optional' => true],
                        ['name' => 'type_titles_en', 'type' => 'string[]', 'optional' => true],
                        ['name' => 'type_ids', 'type' => 'int32[]', 'facet' => true, 'optional' => true],

                        // Members (for the detail pane). Names are searchable; the parallel
                        // id arrays stay index-aligned so the pane can render clickable links.
                        ['name' => 'current_user_names', 'type' => 'string[]', 'optional' => true],
                        ['name' => 'current_user_ids', 'type' => 'string[]', 'index' => false, 'optional' => true],
                        ['name' => 'current_users_count', 'type' => 'int32', 'sort' => true, 'optional' => true],
                        ['name' => 'previous_user_names', 'type' => 'string[]', 'optional' => true],
                        ['name' => 'previous_user_ids', 'type' => 'string[]', 'index' => false, 'optional' => true],

                        ['name' => 'created_at', 'type' => 'int64', 'sort' => true],
                    ],
                    'default_sorting_field' => 'created_at',
                    'enable_nested_fields' => false,
                ],
                'search-parameters' => [
                    // Current members are weighted above previous ones for relevance.
                    'query_by' => 'name_lt,name_en,email,former_names,institution_name_lt,institution_name_en,current_user_names,previous_user_names',
                    'query_by_weights' => '127,127,110,40,6,6,6,3',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],

            // Users - Organization members scoped by tenant_ids derived from current duties
            User::class => [
                'collection-schema' => [
                    'fields' => [
                        ['name' => 'id', 'type' => 'string'],
                        ['name' => 'name', 'type' => 'string', 'infix' => true, 'sort' => true],
                        ['name' => 'email', 'type' => 'string', 'infix' => true, 'optional' => true],
                        ['name' => 'phone', 'type' => 'string', 'optional' => true],
                        ['name' => 'profile_photo_url', 'type' => 'string', 'optional' => true, 'index' => false],

                        // Tenant filtering (CRITICAL for scoped API keys)
                        ['name' => 'tenant_ids', 'type' => 'int32[]', 'facet' => true, 'optional' => true],
                        ['name' => 'tenant_shortname', 'type' => 'string', 'facet' => true, 'optional' => true],

                        // Institution linkage for .own permission filtering
                        ['name' => 'institution_ids', 'type' => 'string[]', 'facet' => true, 'optional' => true],

                        // Duties (for search + the detail pane). Current duties are weighted
                        // above previous ones; parallel id arrays stay index-aligned for links.
                        ['name' => 'pronouns_lt', 'type' => 'string', 'index' => false, 'optional' => true],
                        ['name' => 'pronouns_en', 'type' => 'string', 'index' => false, 'optional' => true],
                        ['name' => 'current_duty_names_lt', 'type' => 'string[]', 'index' => false, 'optional' => true],
                        ['name' => 'current_duty_names_en', 'type' => 'string[]', 'index' => false, 'optional' => true],
                        ['name' => 'current_duty_use_original_names', 'type' => 'bool[]', 'index' => false, 'optional' => true],
                        ['name' => 'previous_duty_names_lt', 'type' => 'string[]', 'index' => false, 'optional' => true],
                        ['name' => 'previous_duty_names_en', 'type' => 'string[]', 'index' => false, 'optional' => true],
                        ['name' => 'previous_duty_use_original_names', 'type' => 'bool[]', 'index' => false, 'optional' => true],
                        ['name' => 'current_duty_names', 'type' => 'string[]', 'facet' => true, 'optional' => true],
                        ['name' => 'current_duty_ids', 'type' => 'string[]', 'index' => false, 'optional' => true],
                        ['name' => 'previous_duty_names', 'type' => 'string[]', 'facet' => true, 'optional' => true],
                        ['name' => 'previous_duty_ids', 'type' => 'string[]', 'index' => false, 'optional' => true],
                        ['name' => 'term_start_dates', 'type' => 'string[]', 'index' => false, 'optional' => true],
                        ['name' => 'term_end_dates', 'type' => 'string[]', 'index' => false, 'optional' => true],
                        ['name' => 'last_term_day', 'type' => 'int64', 'optional' => true],
                        ['name' => 'is_active', 'type' => 'bool', 'facet' => true],

                        ['name' => 'created_at', 'type' => 'int64', 'sort' => true],
                    ],
                    'default_sorting_field' => 'created_at',
                    'enable_nested_fields' => false,
                ],
                'search-parameters' => [
                    // Current duties are weighted above previous ones for relevance.
                    'query_by' => 'name,email,phone,current_duty_names,previous_duty_names',
                    'query_by_weights' => '127,110,100,6,3',
                    'typo_tokens_threshold' => 1,
                    'num_typos' => 2,
                    'prioritize_exact_match' => true,
                    'prioritize_token_position' => true,
                ],
            ],
        ],
    ],

];

foreach ($settings['typesense']['model-settings'] as $model => &$modelSettings) {
    $fields = &$modelSettings['collection-schema']['fields'];
    foreach (['lt', 'en'] as $locale) {
        $fields[] = ['name' => 'search_text_'.$locale, 'type' => 'string', 'optional' => true, 'stem' => true, 'locale' => $locale];
    }
    if (in_array($model, [News::class, Page::class, PublicNews::class, PublicPage::class, Document::class], true)) {
        $fields[] = ['name' => 'body', 'type' => 'string', 'optional' => true];
    }
    if (in_array($model, [News::class, Page::class, PublicNews::class, PublicPage::class], true)) {
        foreach ($fields as &$field) {
            if ($field['name'] === 'title') {
                $field['sort'] = true;
            }
        }
        unset($field);
    }
    unset($fields);
}
unset($modelSettings);

return $settings;
