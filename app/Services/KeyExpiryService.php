<?php

namespace App\Services;

use App\Settings\KeyExpirySettings;
use Illuminate\Support\Carbon;

class KeyExpiryService
{
    public const int WARNING_DAYS = 30;

    public function __construct(private readonly KeyExpirySettings $settings) {}

    /** @return list<array{id: string, name: string, expires_on: string|null, days_left: int|null, status: 'healthy'|'warning'|'error'}> */
    public function keys(): array
    {
        $keys = [];

        foreach ([
            'microsoft_login' => [$this->settings->microsoft_login_expires_on, 'services.microsoft.client_secret'],
            'sharepoint' => [$this->settings->sharepoint_expires_on, 'filesystems.sharepoint.client_secret'],
        ] as $id => [$date, $configKey]) {
            if ($date !== null || filled(config($configKey))) {
                $keys[] = ['id' => $id, 'name' => self::displayName($id), 'expires_on' => $date];
            }
        }

        // Count local calendar dates on a UTC calendar so DST cannot change the interval.
        $today = Carbon::parse(now(config('app.timezone'))->toDateString(), 'UTC');

        return array_map(static function (array $key) use ($today): array {
            $date = $key['expires_on'];
            $days = $date === null ? null : (int) $today->diffInDays(Carbon::parse($date, 'UTC'));

            return [
                ...$key,
                'days_left' => $days,
                'status' => match (true) {
                    $days === null => 'warning',
                    $days <= 0 => 'error',
                    $days <= self::WARNING_DAYS => 'warning',
                    default => 'healthy',
                },
            ];
        }, [...$keys, ...$this->settings->other_keys]);
    }

    /** @return array{status: 'healthy'|'warning'|'error', message: string|null, details: list<array{key: string, value: string}>, last_check: string} */
    public function status(): array
    {
        $keys = $this->keys();
        usort($keys, fn (array $left, array $right): int => ($left['days_left'] ?? PHP_INT_MAX) <=> ($right['days_left'] ?? PHP_INT_MAX));

        $problem = array_find($keys, fn (array $key): bool => $key['status'] !== 'healthy');

        return [
            'status' => $problem['status'] ?? 'healthy',
            'message' => match (true) {
                $problem === null => null,
                $problem['status'] === 'error' => __('sistema.key_expiry.expired'),
                $problem['expires_on'] !== null => __('sistema.key_expiry.expiring'),
                default => __('sistema.key_expiry.missing'),
            },
            'details' => array_map($this->detail(...), $keys),
            'last_check' => (string) now()->toISOString(),
        ];
    }

    public static function displayName(string $id, ?string $fallback = null): string
    {
        return match ($id) {
            'microsoft_login' => __('settings.key_expiry.microsoft_login'),
            'sharepoint' => __('settings.key_expiry.sharepoint'),
            default => $fallback ?? $id,
        };
    }

    /**
     * @param  array{name: string, expires_on: string|null, days_left: int|null}  $key
     * @return array{key: string, value: string}
     */
    private function detail(array $key): array
    {
        return [
            'key' => $key['name'],
            'value' => match (true) {
                $key['days_left'] === null => __('sistema.key_expiry.no_date'),
                $key['days_left'] <= 0 => __('sistema.key_expiry.expired_on', ['date' => $key['expires_on']]),
                default => __('sistema.key_expiry.days_left', ['date' => $key['expires_on'], 'days' => $key['days_left']]),
            },
        ];
    }
}
