<?php

namespace App\Services;

use App\Actions\Dutiables\CheckExOfficioIntegrity;
use App\Enums\MailingListMode;
use App\Enums\MailingListSyncStatus;
use App\Enums\SearchableModelEnum;
use App\Models\MailingList;
use App\Services\Mailman\HyperkittyClient;
use App\Services\Mailman\MailmanClient;
use App\Services\Monitoring\TaskRunLog;
use App\Services\Typesense\TypesenseManager;
use App\Settings\DocumentDiscoverySettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Laravel\Scout\Engines\TypesenseEngine;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Typesense\Client;

class SystemMonitorService
{
    public function __construct(
        private readonly ServiceProbes $probes = new ServiceProbes,
        private readonly TaskRunLog $runs = new TaskRunLog,
    ) {}

    /**
     * How long a live SMTP probe is cached.
     *
     * The probe authenticates against the mail server. Doing that on every page
     * load would hammer the mailbox, and repeated failed auth is itself a way to
     * get an account locked out.
     */
    private const int MAIL_CHECK_TTL = 300;

    /**
     * Seconds to wait on the SMTP socket before giving up on the probe.
     */
    private const int MAIL_PROBE_TIMEOUT = 5;

    /**
     * The scheduler runs every minute, so anything beyond a few minutes is suspect.
     */
    private const int SCHEDULER_HEALTHY_SECONDS = 300;

    private const int SCHEDULER_WARNING_SECONDS = 3600;

    private const int QUEUE_HEALTHY_SECONDS = 600;

    private const int QUEUE_WARNING_SECONDS = 3600;

    /** One job there may take 30 minutes, and nothing reports in while it runs. */
    private const int LONG_RUNNING_QUEUE_HEALTHY_SECONDS = 2700;

    private const int LONG_RUNNING_QUEUE_WARNING_SECONDS = 7200;

    /**
     * Get a complete snapshot of system health.
     *
     * @return array{redis: array, database: array, cache: array, typesense: array, scheduler: array, queue: array, long_running_queue: array, background_work: array, reverb: array, digest: array, ex_officio: array, mail: array, sharepoint_documents: array, mailman: array, integrations: array, system: array}
     */
    public function getAllStatus(): array
    {
        return [
            'redis' => $this->getRedisStatus(),
            'database' => $this->getDatabaseStatus(),
            'cache' => $this->getCacheStatus(),
            'typesense' => $this->getTypesenseStatus(),
            'scheduler' => $this->getSchedulerStatus(),
            'queue' => $this->getQueueStatus(),
            'long_running_queue' => $this->getLongRunningQueueStatus(),
            'background_work' => $this->getBackgroundWorkStatus(),
            'reverb' => $this->probes->reverbStatus(),
            'digest' => $this->getDigestStatus(),
            'ex_officio' => $this->getExOfficioIntegrityStatus(),
            'mail' => $this->getMailStatus(),
            'sharepoint_documents' => $this->getDocumentDiscoveryStatus(),
            'mailman' => $this->getMailmanStatus(),
            'integrations' => $this->getIntegrationsStatus(),
            'system' => $this->getSystemStatus(),
        ];
    }

    public function getExOfficioIntegrityStatus(): array
    {
        $result = Cache::get(CheckExOfficioIntegrity::CACHE_KEY);

        return [
            'status' => $result === null || $result['count'] > 0 ? 'warning' : 'healthy',
            'count' => $result['count'] ?? null,
            'last_check' => $result['checked_at'] ?? null,
            'message' => $result === null ? 'Ex officio integrity has not been checked yet.'
                : ($result['count'] > 0 ? 'Ex officio seats need review.' : null),
        ];
    }

    /**
     * Report whether the task scheduler is actually running.
     *
     * Everything scheduled in the console kernel — digests, reminders, syncs —
     * depends on cron invoking `schedule:run`. When that stops, nothing throws
     * and nothing is logged; the work simply never happens. The heartbeat
     * written by the scheduler itself is the only reliable signal.
     *
     * @return array<string, mixed>
     */
    public function getSchedulerStatus(): array
    {
        return $this->heartbeatStatus(
            TaskRunLog::SCHEDULER,
            self::SCHEDULER_HEALTHY_SECONDS,
            self::SCHEDULER_WARNING_SECONDS,
            neverMessage: 'The scheduler has never reported in. Check that cron runs `schedule:run`.',
            staleMessage: 'The scheduler has not run recently. Check that cron runs `schedule:run`.',
        );
    }

    /**
     * Report whether the default-queue workers are processing jobs.
     *
     * @return array<string, mixed>
     */
    public function getQueueStatus(): array
    {
        return $this->heartbeatStatus(
            TaskRunLog::QUEUE,
            self::QUEUE_HEALTHY_SECONDS,
            self::QUEUE_WARNING_SECONDS,
            neverMessage: 'No queue worker has processed the heartbeat job yet. Check the `laravel-worker` supervisor program.',
            staleMessage: 'Queue workers have not processed a job recently. Check the `laravel-worker` supervisor program.',
        );
    }

    /**
     * The worker of the `long-running` connection: SharePoint, mailing lists, text extraction.
     *
     * @return array<string, mixed>
     */
    public function getLongRunningQueueStatus(): array
    {
        return $this->heartbeatStatus(
            TaskRunLog::LONG_RUNNING_QUEUE,
            self::LONG_RUNNING_QUEUE_HEALTHY_SECONDS,
            self::LONG_RUNNING_QUEUE_WARNING_SECONDS,
            neverMessage: 'The long-running worker has never reported in. Check the `laravel-long-running-worker` supervisor program.',
            staleMessage: 'The long-running worker has not processed a job recently. Check the `laravel-long-running-worker` supervisor program.',
        );
    }

    /**
     * Scheduled tasks and queued jobs that failed, were skipped or did not run on time.
     *
     * @return array{status: string, problems: list<array{name: string, state: string, last_success: string|null, last_failure: string|null, error: string|null}>, details: list<array{key: string, value: string}>, message: string|null}
     */
    public function getBackgroundWorkStatus(): array
    {
        $problems = $this->runs->problems();
        $lastBackup = $this->runs->lastBeat(TaskRunLog::TASK_PREFIX.'database-backup');

        return [
            'status' => $problems === [] ? 'healthy' : 'warning',
            'message' => $problems === [] ? null : trans_choice('sistema.background.problems', count($problems)),
            'problems' => $problems,
            'details' => [
                ['key' => __('sistema.background.failed_jobs'), 'value' => (string) DB::table('failed_jobs')->count()],
                ['key' => __('sistema.background.last_backup'), 'value' => $lastBackup?->format('Y-m-d H:i') ?? '—'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function heartbeatStatus(string $name, int $healthySeconds, int $warningSeconds, string $neverMessage, string $staleMessage): array
    {
        $lastRunAt = $this->runs->lastBeat($name);

        if ($lastRunAt === null) {
            return [
                'status' => 'error',
                'running' => false,
                'last_run' => null,
                'seconds_since_last_run' => null,
                'message' => $neverMessage,
                'last_check' => now()->toISOString(),
            ];
        }

        $secondsSince = (int) $lastRunAt->diffInSeconds(now(), absolute: true);

        $status = match (true) {
            $secondsSince <= $healthySeconds => 'healthy',
            $secondsSince <= $warningSeconds => 'warning',
            default => 'error',
        };

        return [
            'status' => $status,
            'running' => $status === 'healthy',
            'last_run' => $lastRunAt->toISOString(),
            'seconds_since_last_run' => $secondsSince,
            'message' => $status === 'healthy' ? null : $staleMessage,
            'last_check' => now()->toISOString(),
        ];
    }

    /**
     * Whether SharePoint document discovery keeps up. A failing run saves nothing (by design),
     * so the age of the last successful run is the signal — it runs every 15 minutes.
     *
     * @return array<string, mixed>
     */
    public function getDocumentDiscoveryStatus(): array
    {
        // Settings load lazily, so the first property read is what can fail.
        try {
            $settings = app(DocumentDiscoverySettings::class);
            $lastDiscoveryAt = $settings->last_run_at;
            $lastFullDiscoveryAt = $settings->last_full_run_at;
            $skippedFiles = $settings->skipped_files;
        } catch (\Throwable $e) {
            return ['status' => 'error', 'error' => $e->getMessage(), 'last_check' => now()->toISOString()];
        }

        $lastRun = $lastDiscoveryAt ? Carbon::parse($lastDiscoveryAt) : null;
        $minutesSince = $lastRun ? (int) $lastRun->diffInMinutes(now(), absolute: true) : null;

        [$status, $message] = match (true) {
            $minutesSince === null => ['warning', 'Document discovery has not finished yet. Run `sharepoint:discover-documents --dry-run` to check.'],
            $minutesSince <= 60 && $skippedFiles > 0 => ['warning', "Document discovery skips {$skippedFiles} file(s) that keep failing. Search the logs for 'gave up on items'."],
            $minutesSince <= 60 => ['healthy', null],
            $minutesSince <= 24 * 60 => ['warning', 'Document discovery has not finished recently. Check the logs and the long-running queue worker.'],
            default => ['error', 'Document discovery has not finished for over a day. New SharePoint files are not reaching Dokumentai.'],
        };

        return [
            'status' => $status,
            'last_run' => $lastRun?->toISOString(),
            'minutes_since_last_run' => $minutesSince,
            'last_full_run' => $lastFullDiscoveryAt,
            'skipped_files' => $skippedFiles,
            'message' => $message,
            'last_check' => now()->toISOString(),
        ];
    }

    /**
     * Report the health of the notification digest backlog.
     *
     * Items leave the queue only when a digest is successfully mailed, so a
     * growing backlog means email delivery has stalled.
     *
     * @return array<string, mixed>
     */
    public function getDigestStatus(): array
    {
        try {
            $stats = DB::table('notification_digest_queue')
                ->selectRaw('COUNT(*) as pending_items, COUNT(DISTINCT user_id) as users_waiting, MIN(created_at) as oldest_item')
                ->first();

            $pendingItems = (int) ($stats->pending_items ?? 0);
            $usersWaiting = (int) ($stats->users_waiting ?? 0);
            $oldestItem = $stats->oldest_item ?? null;

            $oldestAgeHours = $oldestItem
                ? (int) Carbon::parse($oldestItem)->diffInHours(now(), absolute: true)
                : 0;

            $status = match (true) {
                $pendingItems === 0, $oldestAgeHours < 24 => 'healthy',
                $oldestAgeHours < 72 => 'warning',
                default => 'error',
            };

            return [
                'status' => $status,
                'pending_items' => $pendingItems,
                'users_waiting' => $usersWaiting,
                'oldest_item' => $oldestItem ? Carbon::parse($oldestItem)->toISOString() : null,
                'oldest_age_hours' => $oldestAgeHours,
                'message' => $status === 'healthy'
                    ? null
                    : 'Digest emails are not being delivered — the backlog is not draining.',
                'last_check' => now()->toISOString(),
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage(),
                'last_check' => now()->toISOString(),
            ];
        }
    }

    /**
     * Probe the mail transport for real, rather than only checking that it is configured.
     *
     * Opening the transport performs connect → EHLO → STARTTLS → AUTH without
     * sending a message, so bad credentials surface here. Checking config alone
     * reports "healthy" while every outgoing mail is being rejected.
     *
     * @return array<string, mixed>
     */
    public function getMailStatus(): array
    {
        $config = [
            'driver' => config('mail.default'),
            'host' => config('mail.mailers.smtp.host'),
            'port' => config('mail.mailers.smtp.port'),
            'encryption' => config('mail.mailers.smtp.encryption'),
            'username' => config('mail.mailers.smtp.username'),
            'from' => config('mail.from.address'),
            'configured' => ! empty(config('mail.mailers.smtp.host')),
        ];

        if (! $config['configured']) {
            return array_merge($config, [
                'status' => 'error',
                'authenticated' => false,
                'error' => 'No mail host is configured.',
                'checked_at' => now()->toISOString(),
            ]);
        }

        $probe = Cache::flexible(
            'system.mail_status',
            [self::MAIL_CHECK_TTL, self::MAIL_CHECK_TTL * 6],
            fn () => $this->probeMailTransport(),
            lock: ['seconds' => 15],
        );

        return array_merge($config, $probe);
    }

    /**
     * Open the mail transport and immediately close it.
     *
     * @return array<string, mixed>
     */
    private function probeMailTransport(): array
    {
        $transport = Mail::mailer()->getSymfonyTransport();

        // Only SMTP can be probed; log/array/sendmail have nothing to connect to.
        if (! $transport instanceof SmtpTransport) {
            return [
                'status' => 'warning',
                'authenticated' => false,
                'error' => null,
                'message' => 'The active mailer is not SMTP, so delivery cannot be verified.',
                'checked_at' => now()->toISOString(),
            ];
        }

        // A status page must never hang on an unresponsive mail server.
        $stream = $transport->getStream();

        if ($stream instanceof SocketStream) {
            $stream->setTimeout(self::MAIL_PROBE_TIMEOUT);
        }

        try {
            $transport->start();
            $transport->stop();

            return [
                'status' => 'healthy',
                'authenticated' => true,
                'error' => null,
                'message' => null,
                'checked_at' => now()->toISOString(),
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'error',
                'authenticated' => false,
                'error' => $e->getMessage(),
                'message' => 'The mail server rejected the connection or the credentials.',
                'checked_at' => now()->toISOString(),
            ];
        }
    }

    /**
     * Konferencijos: whether both Mailman logins work and whether any managed list is stuck.
     *
     * @return array<string, mixed>
     */
    public function getMailmanStatus(): array
    {
        $mailman = app(MailmanClient::class);
        $hyperkitty = app(HyperkittyClient::class);

        $lists = rescue(fn (): array => [
            'managed_lists' => MailingList::query()->where('mode', MailingListMode::Managed)->count(),
            'lists_needing_attention' => MailingList::query()
                ->where('mode', MailingListMode::Managed)
                ->whereIn('last_sync_status', [MailingListSyncStatus::Failed, MailingListSyncStatus::NeedsReview])
                ->count(),
            'last_sync' => MailingList::query()->max('last_synced_at'),
            'last_archive_fetch' => MailingList::query()->max('archive_fetched_at'),
            'archive_lists' => $this->mailingListArchiveHealth(),
        ], ['managed_lists' => null, 'lists_needing_attention' => 0, 'last_sync' => null, 'last_archive_fetch' => null, 'archive_lists' => []], report: false);

        if (! $mailman->isConfigured()) {
            return [
                'status' => 'disabled',
                'message' => 'Mailman is not enabled in this environment.',
                ...$lists,
            ];
        }

        $probe = Cache::flexible(
            'system.mailman_status',
            [self::MAIL_CHECK_TTL, self::MAIL_CHECK_TTL * 6],
            fn (): array => [
                'api' => $this->probe(fn () => $mailman->ping()),
                'archive' => $hyperkitty->isConfigured() ? $this->probe(fn () => $hyperkitty->ping()) : 'not configured',
                'checked_at' => now()->toISOString(),
            ],
            lock: ['seconds' => 15],
        );

        $warningMessage = match (true) {
            $probe['archive'] !== 'ok' => 'Archive: '.$probe['archive'],
            collect($lists['archive_lists'])->contains(fn (array $list) => $list['pending_messages'] > 0) => 'Some mailing lists have archive messages awaiting retry.',
            $lists['lists_needing_attention'] > 0 => 'Some managed lists failed to sync or wait for review.',
            default => null,
        };
        $apiOk = $probe['api'] === 'ok';

        return [
            'status' => ! $apiOk ? 'error' : ($warningMessage ? 'warning' : 'healthy'),
            'error' => $apiOk ? null : 'Mailman API: '.$probe['api'],
            'message' => $apiOk ? $warningMessage : null,
            'api' => $probe['api'],
            'archive' => $probe['archive'],
            ...$lists,
            'checked_at' => $probe['checked_at'],
        ];
    }

    /** @return list<array{address: string, last_successful_fetch: string|null, pending_messages: int}> */
    private function mailingListArchiveHealth(): array
    {
        return MailingList::query()->orderBy('address')->get(['address', 'archive_fetched_at', 'archive_pending_messages'])
            ->map(fn (MailingList $list) => [
                'address' => $list->address,
                'last_successful_fetch' => $list->archive_fetched_at?->toIso8601String(),
                'pending_messages' => count($list->archive_pending_messages ?? []),
            ])->all();
    }

    private function probe(callable $call): string
    {
        try {
            $call();

            return 'ok';
        } catch (\Throwable $e) {
            return mb_substr($e->getMessage(), 0, 200);
        }
    }

    /**
     * Get Typesense connection and collection health.
     */
    public function getTypesenseStatus(): array
    {
        try {
            $isConfigured = TypesenseManager::isConfigured();
            $configWarning = TypesenseManager::getConfigWarning();
            $configuredModels = TypesenseManager::getCollections();
            $isEnabled = $isConfigured && ! empty($configuredModels);

            if (! $isEnabled) {
                return [
                    'status' => $isConfigured ? 'disabled' : 'unconfigured',
                    'configured' => $isConfigured,
                    'enabled' => $isEnabled,
                    'config_warning' => $configWarning,
                    'driver' => 'Individual models use searchableUsing() method',
                    'last_check' => now()->toISOString(),
                ];
            }

            $statusLevel = 'healthy';

            $client = app(Client::class);
            $start = microtime(true);
            $health = $client->health->retrieve();
            $connectionTime = (microtime(true) - $start) * 1000;

            $collections = $client->collections->retrieve();
            $collectionsStats = [];
            $totalDocuments = 0;
            $memoryStats = $this->buildTypesenseMemoryStats($client, $collections);

            foreach ($collections as $collection) {
                $collectionName = $collection['name'];
                $numDocs = $collection['num_documents'] ?? 0;
                $totalDocuments += $numDocs;

                $collectionsStats[] = [
                    'name' => $collectionName,
                    'documents' => number_format($numDocs),
                    'fields' => count($collection['fields'] ?? []),
                    'default_sorting_field' => $collection['default_sorting_field'] ?? null,
                ];
            }

            $schemaMismatches = $this->checkTypesenseSchemas($collections);

            return [
                'status' => $health['ok'] ? $statusLevel : 'error',
                'configured' => $isConfigured,
                'enabled' => true,
                'connected' => true,
                'config_warning' => $configWarning,
                'connection_time' => round($connectionTime, 2).'ms',
                'health' => $health,
                'collections' => [
                    'count' => count($collections),
                    'total_documents' => number_format($totalDocuments),
                    'details' => $collectionsStats,
                    'memory' => $memoryStats,
                ],
                'configuration' => [
                    'driver' => 'Models use searchableUsing() method',
                    'global_scout_driver' => config('scout.driver'),
                    'host' => config('scout.typesense.client-settings.nodes.0.host'),
                    'port' => config('scout.typesense.client-settings.nodes.0.port'),
                    'protocol' => config('scout.typesense.client-settings.nodes.0.protocol'),
                    'api_key_configured' => ! empty(config('scout.typesense.client-settings.api_key')),
                    'search_only_key_configured' => ! empty(config('scout.typesense.search_only_key')),
                    'queue_enabled' => config('scout.queue'),
                    'configured_models' => $configuredModels,
                ],
                'schema_validation' => $schemaMismatches,
                'last_check' => now()->toISOString(),
            ];
        } catch (\Exception $e) {
            $isConfigured = TypesenseManager::isConfigured();
            $configWarning = TypesenseManager::getConfigWarning();
            $configuredModels = TypesenseManager::getCollections();

            return [
                'status' => 'error',
                'configured' => $isConfigured,
                'enabled' => $isConfigured && ! empty($configuredModels),
                'connected' => false,
                'config_warning' => $configWarning,
                'error' => $e->getMessage(),
                'error_type' => $e::class,
                'configuration' => [
                    'driver' => 'Models use searchableUsing() method',
                    'global_scout_driver' => config('scout.driver'),
                    'host' => config('scout.typesense.client-settings.nodes.0.host'),
                    'port' => config('scout.typesense.client-settings.nodes.0.port'),
                    'api_key_configured' => ! empty(config('scout.typesense.client-settings.api_key')),
                ],
                'last_check' => now()->toISOString(),
            ];
        }
    }

    /**
     * Get Redis connection and memory status.
     */
    public function getRedisStatus(): array
    {
        try {
            $info = Redis::info();

            return [
                'status' => 'healthy',
                'connected' => true,
                'memory_used' => $this->formatBytes($info['used_memory'] ?? 0),
                'memory_rss' => $this->formatBytes($info['used_memory_rss'] ?? 0),
                'memory_peak' => $this->formatBytes($info['used_memory_peak'] ?? 0),
                'connected_clients' => $info['connected_clients'] ?? 0,
                'commands_processed' => number_format($info['total_commands_processed'] ?? 0),
                'keyspace_hits' => number_format($info['keyspace_hits'] ?? 0),
                'keyspace_misses' => number_format($info['keyspace_misses'] ?? 0),
                'hit_ratio' => $this->calculateHitRatio($info),
                'uptime' => $this->formatUptime($info['uptime_in_seconds'] ?? 0),
                'version' => $info['redis_version'] ?? 'Unknown',
                'last_check' => now()->toISOString(),
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'connected' => false,
                'error' => $e->getMessage(),
                'last_check' => now()->toISOString(),
            ];
        }
    }

    /**
     * Get database connection and size status.
     */
    public function getDatabaseStatus(): array
    {
        try {
            $start = microtime(true);
            DB::connection()->getPdo();
            $connectionTime = (microtime(true) - $start) * 1000;

            $dbSize = DB::select('SELECT 
                ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
                FROM information_schema.tables 
                WHERE table_schema = ?', [config('database.connections.mysql.database')]);

            return [
                'status' => 'healthy',
                'connected' => true,
                'connection_time' => round($connectionTime, 2).'ms',
                'database_size' => ($dbSize[0]->size_mb ?? 0).' MB',
                'driver' => config('database.default'),
                'version' => DB::select('SELECT VERSION() as version')[0]->version ?? 'Unknown',
                'last_check' => now()->toISOString(),
            ];
        } catch (\Exception) {
            return [
                'status' => 'error',
                'connected' => false,
                'error' => __('sistema.status.database_check_failed'),
                'last_check' => now()->toISOString(),
            ];
        }
    }

    /**
     * Get cache driver health by writing and reading a test key.
     */
    public function getCacheStatus(): array
    {
        try {
            $testKey = 'system_status_test_'.time();
            $testValue = 'test_value';

            Cache::put($testKey, $testValue, 60);
            $retrieved = Cache::get($testKey);
            Cache::forget($testKey);

            $working = $retrieved === $testValue;

            return [
                'status' => $working ? 'healthy' : 'warning',
                'driver' => config('cache.default'),
                'working' => $working,
                'test_result' => $working ? 'passed' : 'failed',
                'last_check' => now()->toISOString(),
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'working' => false,
                'error' => $e->getMessage(),
                'last_check' => now()->toISOString(),
            ];
        }
    }

    /**
     * Get integration configuration status (Microsoft, SharePoint, Mail, Scout).
     */
    public function getIntegrationsStatus(): array
    {
        $msConfigured = ! empty(config('services.microsoft.client_id')) && ! empty(config('services.microsoft.client_secret'));
        $spConfigured = ! empty(config('filesystems.sharepoint.client_id')) && ! empty(config('filesystems.sharepoint.client_secret'));
        $mailConfigured = ! empty(config('mail.mailers.smtp.host'));
        $scoutConfigured = ! empty(config('scout.driver')) && config('scout.driver') !== 'null';

        return [
            'microsoft' => [
                'configured' => $msConfigured,
                'client_id_set' => ! empty(config('services.microsoft.client_id')),
                'client_secret_set' => ! empty(config('services.microsoft.client_secret')),
                'redirect_uri' => config('services.microsoft.redirect'),
                'status' => $msConfigured ? 'configured' : 'missing',
            ],
            'sharepoint' => [
                'configured' => $spConfigured,
                'client_id_set' => ! empty(config('filesystems.sharepoint.client_id')),
                'client_secret_set' => ! empty(config('filesystems.sharepoint.client_secret')),
                'tenant_id' => config('filesystems.sharepoint.tenant_id'),
                'status' => $spConfigured ? 'configured' : 'missing',
            ],
            'mail' => [
                'driver' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'encryption' => config('mail.mailers.smtp.encryption'),
                'configured' => $mailConfigured,
                'status' => $mailConfigured ? 'configured' : 'missing',
            ],
            'scout' => [
                'driver' => config('scout.driver'),
                'configured' => $scoutConfigured,
                'queue_enabled' => config('scout.queue'),
                'after_commit' => config('scout.after_commit'),
                'chunk_size' => config('scout.chunk.searchable'),
                'typesense_configured' => TypesenseManager::isConfigured(),
                'status' => $scoutConfigured ? 'configured' : 'disabled',
            ],
        ];
    }

    /**
     * Get general system information (PHP, Laravel, disk, etc.).
     */
    public function getSystemStatus(): array
    {
        return [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'environment' => config('app.env'),
            'debug_mode' => config('app.debug'),
            'timezone' => config('app.timezone'),
            'locale' => config('app.locale'),
            'url' => config('app.url'),
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'disk_space' => $this->getDiskSpace(),
        ];
    }

    /**
     * Build memory statistics from Typesense metrics or fall back to estimates.
     *
     * @param  array<int, array<string, mixed>>  $collections
     * @return array<string, mixed>|null
     */
    private function buildTypesenseMemoryStats(Client $client, array $collections): ?array
    {
        try {
            $stats = $client->metrics->retrieve();

            $typesenseMemoryFields = [
                'active_bytes' => $stats['typesense_memory_active_bytes'] ?? 0,
                'allocated_bytes' => $stats['typesense_memory_allocated_bytes'] ?? 0,
                'resident_bytes' => $stats['typesense_memory_resident_bytes'] ?? 0,
                'mapped_bytes' => $stats['typesense_memory_mapped_bytes'] ?? 0,
                'metadata_bytes' => $stats['typesense_memory_metadata_bytes'] ?? 0,
                'retained_bytes' => $stats['typesense_memory_retained_bytes'] ?? 0,
            ];

            if ($typesenseMemoryFields['active_bytes'] > 0 || $typesenseMemoryFields['resident_bytes'] > 0) {
                return [
                    'active_memory_mb' => round($typesenseMemoryFields['active_bytes'] / 1024 / 1024, 2),
                    'resident_memory_mb' => round($typesenseMemoryFields['resident_bytes'] / 1024 / 1024, 2),
                    'allocated_memory_mb' => round($typesenseMemoryFields['allocated_bytes'] / 1024 / 1024, 2),
                    'mapped_memory_mb' => round($typesenseMemoryFields['mapped_bytes'] / 1024 / 1024, 2),
                    'metadata_memory_mb' => round($typesenseMemoryFields['metadata_bytes'] / 1024 / 1024, 2),
                    'fragmentation_ratio' => $stats['typesense_memory_fragmentation_ratio'] ?? null,
                ];
            }

            return $this->estimateTypesenseMemory($collections);
        } catch (\Exception) {
            return null;
        }
    }

    /**
     * Estimate Typesense memory usage based on collection statistics.
     *
     * @param  array<int, array<string, mixed>>  $collections
     * @return array<string, mixed>|null
     */
    private function estimateTypesenseMemory(array $collections): ?array
    {
        $estimatedMemoryMB = 0;

        foreach ($collections as $collection) {
            $numDocs = $collection['num_documents'] ?? 0;
            $numFields = count($collection['fields'] ?? []);
            $estimatedMemoryMB += ($numDocs * $numFields * 1) / 1024;
        }

        if ($estimatedMemoryMB <= 0) {
            return null;
        }

        return [
            'estimated_collections_mb' => round($estimatedMemoryMB, 2),
            'note' => 'Typesense memory metrics not available, showing estimate',
        ];
    }

    /**
     * Check for schema mismatches between model definitions and actual Typesense collections.
     *
     * @param  array<int, array<string, mixed>>  $collections
     * @return array{has_issues: bool, mismatches: array<int, array<string, mixed>>, checked_at: string}
     */
    private function checkTypesenseSchemas(array $collections): array
    {
        $searchableModels = SearchableModelEnum::getTypesenseModelClasses();
        $mismatches = [];

        foreach ($searchableModels as $modelClass) {
            try {
                $model = new $modelClass;

                if (! ($model->searchableUsing() instanceof TypesenseEngine)) {
                    continue;
                }

                $collectionName = $model->searchableAs();
                $modelFields = $model->toSearchableArray();
                $collection = collect($collections)->firstWhere('name', $collectionName);

                if (! $collection) {
                    $mismatches[] = [
                        'model' => class_basename($modelClass),
                        'collection' => $collectionName,
                        'issue' => 'collection_missing',
                        'message' => 'Collection does not exist in Typesense',
                        'action' => 'Run: php artisan search:reindex "'.class_basename($modelClass).'"',
                    ];

                    continue;
                }

                $typesenseFields = collect($collection['fields'])->pluck('name')->toArray();
                $modelFieldNames = array_keys($modelFields);
                $missingInTypesense = array_diff($modelFieldNames, $typesenseFields);
                $extraInTypesense = array_diff($typesenseFields, $modelFieldNames);

                if (! empty($missingInTypesense) || ! empty($extraInTypesense)) {
                    $mismatches[] = [
                        'model' => class_basename($modelClass),
                        'collection' => $collectionName,
                        'issue' => 'schema_mismatch',
                        'missing_in_typesense' => $missingInTypesense,
                        'extra_in_typesense' => $extraInTypesense,
                        'message' => 'Model schema differs from Typesense collection',
                        'action' => 'Run: php artisan search:reindex "'.class_basename($modelClass).'"',
                    ];
                }
            } catch (\Exception $e) {
                $mismatches[] = [
                    'model' => class_basename($modelClass),
                    'issue' => 'validation_error',
                    'message' => 'Could not validate schema: '.$e->getMessage(),
                ];
            }
        }

        return [
            'has_issues' => ! empty($mismatches),
            'mismatches' => $mismatches,
            'checked_at' => now()->toISOString(),
        ];
    }

    /**
     * Format a byte count into a human-readable string.
     */
    private function formatBytes(int|float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        return round($bytes / (1024 ** $pow), 2).' '.$units[$pow];
    }

    /**
     * Calculate the Redis keyspace hit ratio.
     */
    private function calculateHitRatio(array $info): string
    {
        $hits = $info['keyspace_hits'] ?? 0;
        $misses = $info['keyspace_misses'] ?? 0;
        $total = $hits + $misses;

        if ($total === 0) {
            return 'N/A';
        }

        return round(($hits / $total) * 100, 2).'%';
    }

    /**
     * Format seconds into a human-readable uptime string.
     */
    private function formatUptime(int|float $seconds): string
    {
        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        $minutes = floor(($seconds % 3600) / 60);

        if ($days > 0) {
            return "{$days}d {$hours}h {$minutes}m";
        }

        if ($hours > 0) {
            return "{$hours}h {$minutes}m";
        }

        return "{$minutes}m";
    }

    /**
     * Get disk space usage for the application root.
     *
     * @return array<string, string>|array{error: string}
     */
    private function getDiskSpace(): array
    {
        $path = base_path();

        try {
            $total = disk_total_space($path);
            $free = disk_free_space($path);
            $used = $total - $free;
            $percentage = round(($used / $total) * 100, 1);

            return [
                'total' => $this->formatBytes($total),
                'used' => $this->formatBytes($used),
                'free' => $this->formatBytes($free),
                'percentage' => $percentage.'%',
            ];
        } catch (\Exception) {
            return [
                'error' => 'Unable to determine disk space',
            ];
        }
    }
}
