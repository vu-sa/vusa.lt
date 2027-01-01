<?php

namespace App\Services\Monitoring;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Read-only view of the external monitor. Checks and alerts stay in UptimeRobot, which works when vusa.lt is down.
 * A failed request never throws and never leaves a site looking healthy.
 *
 * @phpstan-type Monitor array{id: int, name: string, address: string|null, href: string, status: 'up'|'down'|'looks_down'|'paused'|'unknown', last_outage: array{started_at: string, seconds: int|null}|null}
 * @phpstan-type Snapshot array{state: 'ok'|'unavailable', checked_at: string|null, monitors: list<Monitor>}
 */
class UptimeRobotClient
{
    private const string API_URL = 'https://api.uptimerobot.com/v3';

    private const string MONITORS_KEY = 'uptimerobot.monitors';

    private const string LAST_GOOD_KEY = 'uptimerobot.monitors.last_good';

    private const int MONITORS_TTL = 300;

    /** Short, so a dead API neither slows every visit nor hides its recovery. */
    private const int FAILURE_TTL = 60;

    private const int LAST_GOOD_TTL = 60 * 60 * 24 * 30;

    private const int UPTIME_TTL = 60 * 60 * 6;

    /** The free plan allows 10 requests a minute, and the monitor list takes one of them. */
    private const int UPTIME_REQUESTS_PER_LOAD = 8;

    private const int UPTIME_DAYS = 30;

    private const int TIMEOUT = 5;

    public function isConfigured(): bool
    {
        return filled(config('services.uptimerobot.api_key'));
    }

    /**
     * Every monitor with its 30-day uptime, or null when no key is set.
     *
     * @return array{state: 'ok'|'unavailable', checked_at: string|null, dashboard_url: string, monitors: list<array{id: int, name: string, address: string|null, href: string, status: 'up'|'down'|'looks_down'|'paused'|'unknown', last_outage: array{started_at: string, seconds: int|null}|null, uptime: float|null}>}|null
     */
    public function overview(): ?array
    {
        $snapshot = $this->snapshot();

        if ($snapshot === null) {
            return null;
        }

        $uptimes = $this->uptimes(array_column($snapshot['monitors'], 'id'), fetch: $snapshot['state'] === 'ok');
        $monitors = [];

        foreach ($snapshot['monitors'] as $monitor) {
            $monitors[] = [...$monitor, 'uptime' => $uptimes[$monitor['id']] ?? null];
        }

        return [
            'state' => $snapshot['state'],
            'checked_at' => $snapshot['checked_at'],
            'dashboard_url' => $this->dashboardUrl(),
            'monitors' => $monitors,
        ];
    }

    /** True only when UptimeRobot itself says a site is down, not when it cannot be reached. */
    public function reportsOutage(): bool
    {
        $snapshot = $this->snapshot();

        return $snapshot !== null
            && $snapshot['state'] === 'ok'
            && in_array('down', array_column($snapshot['monitors'], 'status'), true);
    }

    /**
     * @return Snapshot|null
     */
    private function snapshot(): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $cached = Cache::get(self::MONITORS_KEY);

        if (is_array($cached)) {
            return $cached;
        }

        $monitors = $this->fetchMonitors();

        if ($monitors === null) {
            $snapshot = $this->unavailableSnapshot();
            Cache::put(self::MONITORS_KEY, $snapshot, self::FAILURE_TTL);

            return $snapshot;
        }

        $snapshot = ['state' => 'ok', 'checked_at' => now()->toISOString(), 'monitors' => $monitors];
        Cache::put(self::MONITORS_KEY, $snapshot, self::MONITORS_TTL);
        Cache::put(self::LAST_GOOD_KEY, $snapshot, self::LAST_GOOD_TTL);

        return $snapshot;
    }

    /**
     * @return Snapshot
     */
    private function unavailableSnapshot(): array
    {
        /** @var Snapshot|null $lastGood */
        $lastGood = Cache::get(self::LAST_GOOD_KEY);
        $monitors = [];

        foreach ($lastGood['monitors'] ?? [] as $monitor) {
            $monitors[] = [...$monitor, 'status' => 'unknown'];
        }

        return ['state' => 'unavailable', 'checked_at' => $lastGood['checked_at'] ?? null, 'monitors' => $monitors];
    }

    /**
     * @return list<Monitor>|null
     */
    private function fetchMonitors(): ?array
    {
        try {
            $response = Http::withToken((string) config('services.uptimerobot.api_key'))
                ->acceptJson()
                ->timeout(self::TIMEOUT)
                ->get(self::API_URL.'/monitors', ['limit' => 50]);
        } catch (\Throwable $e) {
            Log::warning('UptimeRobot request threw', ['message' => $e->getMessage()]);

            return null;
        }

        $rows = $response->json('data');

        if ($response->failed() || ! is_array($rows)) {
            Log::warning('UptimeRobot request failed', ['status' => $response->status()]);

            return null;
        }

        $monitors = [];

        foreach ($rows as $row) {
            if (is_array($row) && is_numeric($row['id'] ?? null)) {
                $monitors[] = $this->monitor($row);
            }
        }

        return $monitors;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @return Monitor
     */
    private function monitor(array $row): array
    {
        $id = (int) $row['id'];
        $address = is_string($row['url'] ?? null) ? $row['url'] : null;
        $startedAt = data_get($row, 'lastIncident.startedAt');
        $seconds = data_get($row, 'lastIncident.duration');

        return [
            'id' => $id,
            'name' => (string) ($row['friendlyName'] ?? $address ?? $id),
            'address' => $address,
            'href' => $this->dashboardUrl().'/'.$id,
            'status' => match (is_string($row['status'] ?? null) ? strtoupper($row['status']) : null) {
                'UP' => 'up',
                'DOWN' => 'down',
                'LOOKS_DOWN' => 'looks_down',
                'PAUSED' => 'paused',
                default => 'unknown',
            },
            'last_outage' => is_string($startedAt)
                ? ['started_at' => $startedAt, 'seconds' => is_numeric($seconds) ? (int) $seconds : null]
                : null,
        ];
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, float>
     */
    private function uptimes(array $ids, bool $fetch): array
    {
        $uptimes = [];
        $missing = [];

        foreach ($ids as $id) {
            $cached = Cache::get($this->uptimeKey($id));

            if (is_numeric($cached)) {
                $uptimes[$id] = (float) $cached;
            } else {
                $missing[] = $id;
            }
        }

        $missing = array_slice($missing, 0, self::UPTIME_REQUESTS_PER_LOAD);

        if (! $fetch || $missing === []) {
            return $uptimes;
        }

        $range = [
            'from' => now()->subDays(self::UPTIME_DAYS)->utc()->toIso8601ZuluString(),
            'to' => now()->utc()->toIso8601ZuluString(),
        ];

        $responses = Http::pool(function (Pool $pool) use ($missing, $range): void {
            foreach ($missing as $id) {
                $pool->as((string) $id)
                    ->withToken((string) config('services.uptimerobot.api_key'))
                    ->acceptJson()
                    ->timeout(self::TIMEOUT)
                    ->get(self::API_URL."/monitors/{$id}/stats/uptime", $range);
            }
        });

        foreach ($missing as $id) {
            $response = $responses[$id] ?? null;
            $uptime = $response instanceof Response && $response->successful() ? $response->json('uptime') : null;

            if (! is_numeric($uptime)) {
                Log::warning('UptimeRobot uptime request failed', [
                    'monitor' => $id,
                    'status' => $response instanceof Response ? $response->status() : null,
                ]);

                continue;
            }

            $uptimes[$id] = (float) $uptime;
            Cache::put($this->uptimeKey($id), $uptimes[$id], self::UPTIME_TTL);
        }

        return $uptimes;
    }

    private function uptimeKey(int $id): string
    {
        return "uptimerobot.uptime.{$id}";
    }

    private function dashboardUrl(): string
    {
        return rtrim((string) config('services.uptimerobot.dashboard_url'), '/');
    }
}
