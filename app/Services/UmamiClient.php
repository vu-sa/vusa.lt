<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Read-only client for the self-hosted Umami analytics API.
 *
 * Only ever used server-side, for the tenant statistics on the Svetainė dashboard. The
 * public tracker is a plain script tag rendered in app.blade.php and does not go through
 * here.
 *
 * Two deliberate behaviours:
 * - Every failure degrades to `null` rather than an exception. Analytics are a nice-to-have
 *   on an admin page; a down or slow Umami must never break the dashboard.
 * - Responses are cached, because these numbers do not need to be real-time and the
 *   dashboard is re-rendered on every tenant switch.
 *
 * API note: this targets Umami **v3**, whose parameters differ from the widely published
 * v2 documentation. Scoping uses `hostname=` (v2's `host=` is silently ignored, returning
 * unfiltered totals) and page breakdowns use `type=path` (v2's `type=url` returns 400).
 */
class UmamiClient
{
    private const string TOKEN_CACHE_KEY = 'umami.api_token';

    /** Well under Umami's own token lifetime, so a cached token is not served past expiry. */
    private const TOKEN_TTL = 60 * 60 * 6;

    private const int RESULT_TTL = 60 * 10;

    private const int STALE_TTL = 60 * 60;

    private const int REFRESH_LOCK_SECONDS = 30;

    private const int TIMEOUT = 5;

    private const int PATH_VIEWS_LIMIT = 1000;

    private const int DAILY_SERIES_MAX_DAYS = 92;

    /** Scrapers on Singapore and China cloud servers pass as ordinary Chrome and were nearly half of all visits. */
    private const string COUNTRY_FILTER = 'neq.SG,CN';

    /**
     * Whether the API is configured at all. Staging and CI leave it empty.
     */
    public function isConfigured(): bool
    {
        return filled(config('services.umami.api_url'))
            && filled(config('services.umami.website_id'))
            && filled(config('services.umami.username'));
    }

    /**
     * Totals, a daily series, the most viewed pages and the traffic sources for one tenant's hostname.
     *
     * @return array{totals: array{pageviews: int, visitors: int, visits: int, bounces: int, totaltime: int}, series: list<array{date: string, pageviews: int, visitors: int}>, topPages: list<array{path: string, views: int}>, sources: array{channels: list<array{channel: string, visitors: int}>, referrers: list<array{domain: string, visitors: int}>}}|null
     */
    public function overview(string $hostname, CarbonInterface $start, CarbonInterface $end): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $cacheKey = sprintf('umami.overview.%s.%s.%s', $hostname, $start->toDateString(), $end->toDateString());

        return $this->rememberFlexible($cacheKey, function () use ($hostname, $start, $end) {
            $range = $this->range($start, $end, ['hostname' => $hostname]);

            $stats = $this->get('stats', $range);

            if ($stats === null) {
                return null;
            }

            return [
                'totals' => $this->normalizeTotals($stats),
                'series' => $this->normalizeSeries($this->get('pageviews', $range + $this->seriesUnit($start, $end)) ?? []),
                'topPages' => $this->normalizeTopPages($this->get('metrics', $range + ['type' => 'path', 'limit' => 10]) ?? []),
                'sources' => $this->sources($range, referrerLimit: 8),
            ];
        });
    }

    /**
     * Totals, a series and the traffic sources for one record's public URLs.
     *
     * Paths are derived server-side from the record, never taken from the client, so nobody can probe
     * traffic for an arbitrary URL. Several paths (an event's lt and en pages) are counted together:
     * Umami reads a comma-separated value as "any of".
     *
     * @param  list<string>  $paths
     * @return array{totals: array{pageviews: int, visitors: int, visits: int, bounces: int, totaltime: int}, series: list<array{date: string, pageviews: int, visitors: int}>, sources: array{channels: list<array{channel: string, visitors: int}>, referrers: list<array{domain: string, visitors: int}>}}|null
     */
    public function contentStats(string $hostname, array $paths, CarbonInterface $start, CarbonInterface $end): ?array
    {
        if (! $this->isConfigured() || $paths === []) {
            return null;
        }

        $cacheKey = sprintf('umami.content.%s.%s.%s.%s', $hostname, md5(implode(',', $paths)), $start->toDateString(), $end->toDateString());

        return $this->rememberFlexible($cacheKey, function () use ($hostname, $paths, $start, $end) {
            $range = $this->range($start, $end, ['hostname' => $hostname, 'path' => implode(',', $paths)]);

            $stats = $this->get('stats', $range);

            if ($stats === null) {
                return null;
            }

            return [
                'totals' => $this->normalizeTotals($stats),
                'series' => $this->normalizeSeries($this->get('pageviews', $range + $this->seriesUnit($start, $end)) ?? []),
                'sources' => $this->sources($range, referrerLimit: 3),
            ];
        });
    }

    /**
     * Views per path on one hostname, for the view counts in content lists.
     *
     * One call covers a whole list. `complete` is false when the site has more paths than the limit:
     * a path missing from a truncated list has an unknown count, not zero.
     *
     * @return array{views: array<string, int>, complete: bool}|null
     */
    public function pathViews(string $hostname, CarbonInterface $start, CarbonInterface $end, int $limit = self::PATH_VIEWS_LIMIT): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $cacheKey = sprintf('umami.paths.%s.%s.%s.%d', $hostname, $start->toDateString(), $end->toDateString(), $limit);

        return $this->rememberFlexible($cacheKey, function () use ($hostname, $start, $end, $limit) {
            $metrics = $this->get('metrics', $this->range($start, $end, ['hostname' => $hostname, 'type' => 'path', 'limit' => $limit]));

            if ($metrics === null) {
                return null;
            }

            $views = [];

            foreach ($this->normalizeTopPages($metrics) as $row) {
                $views[$row['path']] = $row['views'];
            }

            return ['views' => $views, 'complete' => count($views) < $limit];
        });
    }

    /**
     * Serve stale analytics while refreshing after the response, keeping the prior value if a background refresh fails.
     *
     * @template T of array<string, mixed>
     *
     * @param  Closure(): (T|null)  $fetch
     * @return T|null
     */
    private function rememberFlexible(string $cacheKey, Closure $fetch): ?array
    {
        /** @var T|null */
        return Cache::flexible(
            $cacheKey,
            [self::RESULT_TTL, self::STALE_TTL],
            function () use ($cacheKey, $fetch): ?array {
                $fresh = $fetch();

                if ($fresh !== null) {
                    return $fresh;
                }

                $previous = Cache::get($cacheKey);

                return is_array($previous) ? $previous : null;
            },
            lock: ['seconds' => self::REFRESH_LOCK_SECONDS],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function range(CarbonInterface $start, CarbonInterface $end, array $filters): array
    {
        return ['startAt' => $start->getTimestampMs(), 'endAt' => $end->getTimestampMs(), 'country' => self::COUNTRY_FILTER, ...$filters];
    }

    /**
     * Umami has no week unit, so a long range drops to months rather than plotting hundreds of days.
     *
     * @return array{unit: string, timezone: string}
     */
    private function seriesUnit(CarbonInterface $start, CarbonInterface $end): array
    {
        return [
            'unit' => $start->diffInDays($end) > self::DAILY_SERIES_MAX_DAYS ? 'month' : 'day',
            'timezone' => (string) config('app.timezone', 'UTC'),
        ];
    }

    /**
     * @param  array<string, mixed>  $range
     * @return array{channels: list<array{channel: string, visitors: int}>, referrers: list<array{domain: string, visitors: int}>}
     */
    private function sources(array $range, int $referrerLimit): array
    {
        $channels = [];

        foreach ($this->get('metrics', $range + ['type' => 'channel']) ?? [] as $row) {
            if (is_array($row) && isset($row['x'])) {
                $channels[] = ['channel' => (string) $row['x'], 'visitors' => (int) ($row['y'] ?? 0)];
            }
        }

        $referrers = [];

        foreach ($this->get('metrics', $range + ['type' => 'referrer', 'limit' => $referrerLimit]) ?? [] as $row) {
            if (is_array($row) && filled($row['x'] ?? null)) {
                $referrers[] = ['domain' => (string) $row['x'], 'visitors' => (int) ($row['y'] ?? 0)];
            }
        }

        return ['channels' => $channels, 'referrers' => $referrers];
    }

    /**
     * @param  array<array-key, mixed>  $stats
     * @return array{pageviews: int, visitors: int, visits: int, bounces: int, totaltime: int}
     */
    private function normalizeTotals(array $stats): array
    {
        return [
            'pageviews' => (int) ($stats['pageviews'] ?? 0),
            'visitors' => (int) ($stats['visitors'] ?? 0),
            'visits' => (int) ($stats['visits'] ?? 0),
            'bounces' => (int) ($stats['bounces'] ?? 0),
            'totaltime' => (int) ($stats['totaltime'] ?? 0),
        ];
    }

    /**
     * GET a website-scoped endpoint, re-authenticating once if the cached token expired.
     *
     * @param  array<string, mixed>  $query
     * @return array<array-key, mixed>|null
     */
    private function get(string $endpoint, array $query): ?array
    {
        $response = $this->request($endpoint, $query);

        if ($response?->status() === 401) {
            Cache::forget(self::TOKEN_CACHE_KEY);
            $response = $this->request($endpoint, $query);
        }

        if ($response === null || $response->failed()) {
            Log::warning('Umami request failed', [
                'endpoint' => $endpoint,
                'status' => $response?->status(),
            ]);

            return null;
        }

        $data = $response->json();

        return is_array($data) ? $data : null;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function request(string $endpoint, array $query): ?Response
    {
        $token = $this->token();

        if ($token === null) {
            return null;
        }

        $url = sprintf(
            '%s/api/websites/%s/%s',
            rtrim((string) config('services.umami.api_url'), '/'),
            config('services.umami.website_id'),
            $endpoint
        );

        try {
            return Http::withToken($token)->timeout(self::TIMEOUT)->get($url, $query);
        } catch (\Throwable $e) {
            Log::warning('Umami request threw', ['endpoint' => $endpoint, 'message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Bearer token from username/password, cached between requests.
     */
    private function token(): ?string
    {
        $token = Cache::remember(self::TOKEN_CACHE_KEY, self::TOKEN_TTL, function () {
            try {
                $response = Http::timeout(self::TIMEOUT)
                    ->post(rtrim((string) config('services.umami.api_url'), '/').'/api/auth/login', [
                        'username' => config('services.umami.username'),
                        'password' => config('services.umami.password'),
                    ]);
            } catch (\Throwable $e) {
                Log::warning('Umami login threw', ['message' => $e->getMessage()]);

                return null;
            }

            if ($response->failed()) {
                Log::warning('Umami login failed', ['status' => $response->status()]);

                return null;
            }

            return $response->json('token');
        });

        // Never cache a failed login — the next request should try again.
        if (! is_string($token) || $token === '') {
            Cache::forget(self::TOKEN_CACHE_KEY);

            return null;
        }

        return $token;
    }

    /**
     * Umami returns `[{x: '2026-07-01', y: 12}, …]` per metric; flatten pageviews and
     * sessions into one row per day for charting.
     *
     * @param  array<array-key, mixed>  $series
     * @return list<array{date: string, pageviews: int, visitors: int}>
     */
    private function normalizeSeries(array $series): array
    {
        $visitorsByDate = [];

        foreach ($series['sessions'] ?? [] as $point) {
            if (is_array($point) && isset($point['x'])) {
                $visitorsByDate[(string) $point['x']] = (int) ($point['y'] ?? 0);
            }
        }

        $rows = [];

        foreach ($series['pageviews'] ?? [] as $point) {
            if (! is_array($point) || ! isset($point['x'])) {
                continue;
            }

            $date = (string) $point['x'];

            $rows[] = [
                'date' => $date,
                'pageviews' => (int) ($point['y'] ?? 0),
                'visitors' => $visitorsByDate[$date] ?? 0,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<array-key, mixed>  $metrics
     * @return list<array{path: string, views: int}>
     */
    private function normalizeTopPages(array $metrics): array
    {
        $rows = [];

        foreach ($metrics as $metric) {
            if (! is_array($metric) || ! isset($metric['x'])) {
                continue;
            }

            $rows[] = [
                'path' => (string) $metric['x'],
                'views' => (int) ($metric['y'] ?? 0),
            ];
        }

        return $rows;
    }
}
