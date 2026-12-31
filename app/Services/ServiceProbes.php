<?php

namespace App\Services;

use App\Services\LimeSurvey\LimeSurveyClient;
use App\Services\Typesense\TypesenseManager;
use Illuminate\Support\Facades\Http;
use Typesense\Client;

/**
 * Cheap liveness probes, fast enough for the public `/up` endpoint (see DiagnoseHealth).
 * SystemMonitorService keeps the detailed, admin-only diagnostics.
 */
class ServiceProbes
{
    /**
     * Probes Reverb's own `/up` over the host and port Laravel publishes broadcasts to.
     *
     * @return array<string, mixed>
     */
    public function reverbStatus(): array
    {
        if (config('broadcasting.default') !== 'reverb') {
            return ['status' => 'disabled', 'last_check' => now()->toISOString()];
        }

        $options = config('broadcasting.connections.reverb.options');
        $url = sprintf('%s://%s:%s/up', $options['scheme'] ?? 'http', $options['host'] ?? '127.0.0.1', $options['port'] ?? 6001);

        try {
            $response = Http::timeout(2)->get($url);
        } catch (\Throwable $e) {
            return ['status' => 'error', 'url' => $url, 'error' => $e->getMessage(), 'last_check' => now()->toISOString()];
        }

        return [
            'status' => $response->successful() ? 'healthy' : 'error',
            'url' => $url,
            'http_status' => $response->status(),
            'last_check' => now()->toISOString(),
        ];
    }

    public function typesenseIsUp(): bool
    {
        try {
            return (app(Client::class)->health->retrieve()['ok'] ?? false) === true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function diskUsedPercent(): ?float
    {
        $total = @disk_total_space(base_path());
        $free = @disk_free_space(base_path());

        if (! $total || $free === false) {
            return null;
        }

        return round(($total - $free) / $total * 100, 1);
    }

    public function formatBytes(int|float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        return round($bytes / (1024 ** $pow), 2).' '.$units[$pow];
    }

    /** @return array<string, string>|array{error: string} */
    public function diskSpace(): array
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

    /**
     * Get integration configuration status (Microsoft, SharePoint, LimeSurvey, Mail, Scout).
     *
     * @return array<string, array<string, mixed>>
     */
    public function integrationsStatus(): array
    {
        $msConfigured = ! empty(config('services.microsoft.client_id')) && ! empty(config('services.microsoft.client_secret'));
        $spConfigured = ! empty(config('filesystems.sharepoint.client_id')) && ! empty(config('filesystems.sharepoint.client_secret'));
        $limeSurveyConfigured = app(LimeSurveyClient::class)->isConfigured();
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
            'limesurvey' => [
                'configured' => $limeSurveyConfigured,
                'url' => config('services.limesurvey.url'),
                'status' => $limeSurveyConfigured ? 'configured' : 'missing',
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
}
