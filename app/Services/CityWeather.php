<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Measured weather in a VU city, so the background and the winter tree can snow, rain, cloud over and drift
 * with the real place. Hourly station observations of meteo.lt (LHMT), not a forecast model; the source must be named.
 */
class CityWeather
{
    /** The VU cities a person can follow: Vilnius, the Kaunas faculty and the Šiauliai academy. */
    public const array CITIES = [
        'vilnius' => ['station' => 'vilniaus-ams', 'latitude' => 54.6872, 'longitude' => 25.2797],
        'kaunas' => ['station' => 'kauno-ams', 'latitude' => 54.8985, 'longitude' => 23.9036],
        'siauliai' => ['station' => 'siauliu-ams', 'latitude' => 55.9349, 'longitude' => 23.3137],
    ];

    private const string ENDPOINT = 'https://api.meteo.lt/v1/stations/%s/observations/latest';

    private const int TIMEOUT = 3;

    private const int CACHE_MINUTES = 10;

    private const int STALE_MINUTES = 60;

    private const int FAILURE_CACHE_MINUTES = 2;

    /** A station silent for longer than this has no current weather. */
    private const int MAX_AGE_HOURS = 3;

    /** Bump when the cached shape changes, so a deploy never serves an entry missing a field. */
    private const string CACHE_VERSION = 'v5';

    /**
     * @return array{city: string, snow: int, rain: int, condition: string, cloudCover: int, wind: float, isDay: bool, temperature: float, feelsLike: float|null}|null
     */
    public function current(string $city = 'vilnius'): ?array
    {
        $city = array_key_exists($city, self::CITIES) ? $city : 'vilnius';
        $key = 'city-weather:'.self::CACHE_VERSION.':'.$city;

        $cached = Cache::get($key);

        if ($cached === false) {
            return null;
        }

        if (is_array($cached)) {
            return Cache::flexible(
                $key,
                [self::CACHE_MINUTES * 60, self::STALE_MINUTES * 60],
                fn (): array => $this->fetch($city) ?? $cached,
                lock: ['seconds' => self::TIMEOUT + 5],
            );
        }

        $cached = $this->refresh($key, $city);

        return is_array($cached) ? $cached : null;
    }

    /**
     * One request per city at a time: meteo.lt blocks addresses that ask too often.
     *
     * @return array<string, mixed>|false
     */
    private function refresh(string $key, string $city): array|false
    {
        try {
            return Cache::lock($key.':lock', self::TIMEOUT + 2)->block(self::TIMEOUT + 1, function () use ($key, $city): array|false {
                $cached = Cache::get($key);

                if ($cached !== null) {
                    return $cached;
                }

                $fresh = $this->fetch($city);

                if ($fresh === null) {
                    // Failed lookups cache briefly so a single transient timeout does not blank weather city-wide.
                    Cache::put($key, false, now()->addMinutes(self::FAILURE_CACHE_MINUTES));

                    return false;
                }

                return Cache::flexible(
                    $key,
                    [self::CACHE_MINUTES * 60, self::STALE_MINUTES * 60],
                    static fn (): array => $fresh,
                    lock: ['seconds' => self::TIMEOUT + 5],
                );
            });
        } catch (LockTimeoutException) {
            return false;
        }
    }

    /**
     * @return array{city: string, snow: int, rain: int, condition: string, cloudCover: int, wind: float, isDay: bool, temperature: float, feelsLike: float|null}|null
     */
    private function fetch(string $city): ?array
    {
        try {
            $response = Http::timeout(self::TIMEOUT)->get(sprintf(self::ENDPOINT, self::CITIES[$city]['station']));
            $observation = $response->successful() ? $this->latest($response->json('observations')) : null;
        } catch (\Throwable $exception) {
            Log::info('Weather lookup failed', ['city' => $city, 'message' => $exception->getMessage()]);

            return null;
        }

        if ($observation === null) {
            return null;
        }

        $cloudCover = (int) round((float) ($observation['cloudCover'] ?? 0));
        $code = $observation['conditionCode'] ?? null;
        $feelsLike = $observation['feelsLikeTemperature'] ?? null;

        return [
            'city' => $city,
            'snow' => self::snow($code),
            'rain' => self::condition($code, $cloudCover) === 'rain' ? self::strength((string) $code) : 0,
            'condition' => self::condition($code, $cloudCover),
            'cloudCover' => $cloudCover,
            'wind' => round((float) ($observation['windSpeed'] ?? 0), 1),
            'isDay' => self::isDay($city),
            'temperature' => round((float) $observation['airTemperature'], 1),
            'feelsLike' => $feelsLike === null ? null : round((float) $feelsLike, 1),
        ];
    }

    /**
     * The newest observation with a temperature, unless the station has gone silent.
     *
     * @return array<string, mixed>|null
     */
    private function latest(mixed $observations): ?array
    {
        $newest = collect(is_array($observations) ? $observations : [])
            ->filter(fn (mixed $row): bool => is_array($row) && isset($row['observationTimeUtc'], $row['airTemperature']))
            ->sortByDesc('observationTimeUtc')
            ->first();

        if ($newest === null) {
            return null;
        }

        $at = CarbonImmutable::parse($newest['observationTimeUtc'], 'UTC');

        return $at->lt(now()->subHours(self::MAX_AGE_HOURS)) ? null : $newest;
    }

    /** 0 none, 1 light, 2 moderate, 3 heavy. */
    private static function snow(?string $code): int
    {
        return $code !== null && str_contains($code, 'snow') ? self::strength($code) : 0;
    }

    private static function strength(string $code): int
    {
        return match (true) {
            str_contains($code, 'light') => 1,
            str_contains($code, 'heavy') => 3,
            default => 2,
        };
    }

    /**
     * meteo.lt codes collapsed to what the page names. Any other code is precipitation (rain, sleet,
     * hail, thunder); observations also use codes missing from its documentation, e.g. `snow-showers`.
     */
    private static function condition(?string $code, int $cloudCover): string
    {
        return match (true) {
            $code === null => $cloudCover >= 50 ? 'cloudy' : 'clear',
            str_contains($code, 'snow') => 'snow',
            in_array($code, ['clear', 'partly-cloudy'], true) => 'clear',
            str_contains($code, 'cloud') => 'cloudy',
            str_contains($code, 'fog') => 'fog',
            default => 'rain',
        };
    }

    private static function isDay(string $city): bool
    {
        $sun = date_sun_info(now()->getTimestamp(), self::CITIES[$city]['latitude'], self::CITIES[$city]['longitude']);
        $now = now()->getTimestamp();

        return $now >= $sun['sunrise'] && $now < $sun['sunset'];
    }
}
