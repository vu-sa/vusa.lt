<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Current weather in a VU city for the winter tree: snow, cloud cover and wind, so the page can snow,
 * cloud over and drift with the real place. Open-Meteo needs no key and the request carries no user data.
 */
class CityWeather
{
    /** The VU cities a person can follow: Vilnius, the Kaunas faculty and the Šiauliai academy. */
    public const array CITIES = [
        'vilnius' => [54.6872, 25.2797],
        'kaunas' => [54.8985, 23.9036],
        'siauliai' => [55.9349, 23.3137],
    ];

    private const string ENDPOINT = 'https://api.open-meteo.com/v1/forecast';

    private const int TIMEOUT = 3;

    private const int CACHE_MINUTES = 15;

    private const int FAILURE_CACHE_MINUTES = 2;

    /** Bump when the cached shape changes, so a deploy never serves an entry missing a field. */
    private const string CACHE_VERSION = 'v3';

    /** WMO weather codes for snowfall, by intensity (1 light … 3 heavy). */
    private const array SNOW_CODES = [71 => 1, 85 => 1, 77 => 1, 73 => 2, 75 => 3, 86 => 3];

    /** WMO code ranges collapsed to what the page names: clear, cloudy, fog, rain, snow. */
    private static function condition(int $code): string
    {
        return match (true) {
            isset(self::SNOW_CODES[$code]) => 'snow',
            $code <= 1 => 'clear',
            $code <= 3 => 'cloudy',
            $code <= 48 => 'fog',
            default => 'rain',
        };
    }

    /**
     * @return array{city: string, snow: int, condition: string, cloudCover: int, wind: float, isDay: bool, temperature: float}|null
     */
    public function current(string $city = 'vilnius'): ?array
    {
        $city = array_key_exists($city, self::CITIES) ? $city : 'vilnius';

        $key = 'season-tree:weather:'.self::CACHE_VERSION.':'.$city;
        $cached = Cache::get($key);

        if ($cached !== null) {
            return is_array($cached) ? $cached : null;
        }

        $fresh = $this->fetch($city);
        // Failed lookups cache briefly so a single transient timeout does not blank weather city-wide for 15 minutes.
        Cache::put($key, $fresh ?? false, now()->addMinutes($fresh === null ? self::FAILURE_CACHE_MINUTES : self::CACHE_MINUTES));

        return $fresh;
    }

    /**
     * @return array{city: string, snow: int, condition: string, cloudCover: int, wind: float, isDay: bool, temperature: float}|null
     */
    private function fetch(string $city): ?array
    {
        [$latitude, $longitude] = self::CITIES[$city];

        try {
            $response = Http::timeout(self::TIMEOUT)->get(self::ENDPOINT, [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'weather_code,cloud_cover,wind_speed_10m,is_day,temperature_2m',
                'wind_speed_unit' => 'ms',
                'timezone' => 'Europe/Vilnius',
            ]);

            if ($response->failed()) {
                return null;
            }

            $current = $response->json('current');
        } catch (\Throwable $exception) {
            Log::info('Weather lookup failed', ['city' => $city, 'message' => $exception->getMessage()]);

            return null;
        }

        if (! is_array($current) || ! isset($current['weather_code'])) {
            return null;
        }

        return [
            'city' => $city,
            'snow' => self::SNOW_CODES[(int) $current['weather_code']] ?? 0,
            'condition' => self::condition((int) $current['weather_code']),
            'cloudCover' => (int) round((float) ($current['cloud_cover'] ?? 0)),
            'wind' => round((float) ($current['wind_speed_10m'] ?? 0), 1),
            'isDay' => (bool) ($current['is_day'] ?? true),
            'temperature' => round((float) ($current['temperature_2m'] ?? 0), 1),
        ];
    }
}
