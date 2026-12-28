<?php

use App\Services\KeyExpiryService;
use App\Settings\KeyExpirySettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'app.timezone' => 'Europe/Vilnius',
        'services.microsoft.client_secret' => null,
        'filesystems.sharepoint.client_secret' => null,
        'settings.cache.enabled' => false,
    ]);
    // It is already March 29 in Vilnius, before the clock moves forward that morning.
    $this->travelTo(Carbon::parse('2026-03-28 22:30:00', 'UTC'));
});

test('counts whole days from the local calendar including the expiry day', function (string $date, int $days, string $status): void {
    app(KeyExpirySettings::class)->fill(['microsoft_login_expires_on' => $date])->save();

    expect(app(KeyExpiryService::class)->keys())->toBe([[
        'id' => 'microsoft_login',
        'name' => __('settings.key_expiry.microsoft_login'),
        'expires_on' => $date,
        'days_left' => $days,
        'status' => $status,
    ]]);
})->with([
    '31 days' => ['2026-04-29', 31, 'healthy'],
    '30 days' => ['2026-04-28', 30, 'warning'],
    'next day after DST change' => ['2026-03-30', 1, 'warning'],
    'expiry day' => ['2026-03-29', 0, 'error'],
    'previous day' => ['2026-03-28', -1, 'error'],
]);

test('an unconfigured key with no date is omitted and leaves system status healthy', function (): void {
    $service = app(KeyExpiryService::class);

    expect($service->keys())->toBeEmpty()
        ->and($service->status())->toMatchArray(['status' => 'healthy', 'message' => null, 'details' => []]);
});

test('reports a missing date for a configured secret without exposing its value', function (): void {
    config(['filesystems.sharepoint.client_secret' => 'key-expiry-test-secret']);
    $service = app(KeyExpiryService::class);

    expect($service->keys())->toBe([[
        'id' => 'sharepoint',
        'name' => __('settings.key_expiry.sharepoint'),
        'expires_on' => null,
        'days_left' => null,
        'status' => 'warning',
    ]])
        ->and($service->status())->toMatchArray([
            'status' => 'warning',
            'message' => __('sistema.key_expiry.missing'),
            'details' => [['key' => __('settings.key_expiry.sharepoint'), 'value' => __('sistema.key_expiry.no_date')]],
        ])
        ->and(json_encode([$service->keys(), $service->status()], JSON_THROW_ON_ERROR))->not->toContain('key-expiry-test-secret');
});

test('uses the worst status and orders details from the earliest date to the missing dates', function (): void {
    config(['services.microsoft.client_secret' => 'configured']);
    $settings = app(KeyExpirySettings::class);
    $settings->fill([
        'sharepoint_expires_on' => '2026-03-30',
        'other_keys' => [
            ['id' => 'later', 'name' => 'Later key', 'expires_on' => '2026-04-29'],
            ['id' => 'expired', 'name' => 'Expired key', 'expires_on' => '2026-03-28'],
        ],
    ])->save();
    $service = app(KeyExpiryService::class);

    expect($service->status())->toMatchArray([
        'status' => 'error',
        'message' => __('sistema.key_expiry.expired'),
        'details' => [
            ['key' => 'Expired key', 'value' => __('sistema.key_expiry.expired_on', ['date' => '2026-03-28'])],
            ['key' => __('settings.key_expiry.sharepoint'), 'value' => __('sistema.key_expiry.days_left', ['date' => '2026-03-30', 'days' => 1])],
            ['key' => 'Later key', 'value' => __('sistema.key_expiry.days_left', ['date' => '2026-04-29', 'days' => 31])],
            ['key' => __('settings.key_expiry.microsoft_login'), 'value' => __('sistema.key_expiry.no_date')],
        ],
        'last_check' => '2026-03-28T22:30:00.000000Z',
    ]);

    $settings->fill(['other_keys' => []])->save();

    expect($service->status())->toMatchArray(['status' => 'warning', 'message' => __('sistema.key_expiry.expiring')]);
});
