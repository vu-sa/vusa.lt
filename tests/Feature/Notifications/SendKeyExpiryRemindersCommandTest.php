<?php

use App\Models\User;
use App\Notifications\KeyExpiringNotification;
use App\Settings\KeyExpirySettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'app.timezone' => 'Europe/Vilnius',
        'services.microsoft.client_secret' => null,
        'filesystems.sharepoint.client_secret' => null,
        'settings.cache.enabled' => false,
    ]);
    $this->travelTo(Carbon::parse('2026-12-01 09:10:00', 'Europe/Vilnius'));
});

test('sends each milestone once to active super admins only', function (): void {
    $admin = makeAdminUser();
    $reader = User::factory()->create()->givePermissionTo('roles.read.*');
    $inactiveAdmin = User::factory()->create(['is_active' => false])->assignRole(config('permission.super_admin_role_name'));
    $deletedAdmin = User::factory()->create()->assignRole(config('permission.super_admin_role_name'));
    $deletedAdmin->delete();
    Notification::fake();
    app(KeyExpirySettings::class)->fill(['microsoft_login_expires_on' => '2026-12-31'])->save();

    foreach ([1 => 1, 24 => 2, 31 => 3] as $day => $sent) {
        $this->travelTo(Carbon::create(2026, 12, $day, 9, 10, 0, 'Europe/Vilnius'));
        $this->artisan('notifications:key-expiry-reminders')->assertSuccessful();
        $this->artisan('notifications:key-expiry-reminders')->assertSuccessful();

        Notification::assertSentToTimes($admin, KeyExpiringNotification::class, $sent);
    }

    Notification::assertNotSentTo([$reader, $inactiveAdmin, $deletedAdmin], KeyExpiringNotification::class);
    foreach ([30, 7, 0] as $milestone) {
        $this->assertDatabaseHas('notification_deliveries', [
            'delivery_key' => "key-expiry:microsoft_login:2026-12-31:{$milestone}:{$admin->id}",
        ]);
    }
});

test('catches a missed day at the current milestone and reports the actual days left', function (): void {
    $admin = makeAdminUser();
    Notification::fake();
    app(KeyExpirySettings::class)->fill(['sharepoint_expires_on' => '2026-12-30'])->save();

    $this->artisan('notifications:key-expiry-reminders')->assertSuccessful();
    $this->travel(1)->day();
    $this->artisan('notifications:key-expiry-reminders')->assertSuccessful();

    Notification::assertSentToTimes($admin, KeyExpiringNotification::class, 1);
    Notification::assertSentTo($admin, KeyExpiringNotification::class, fn (KeyExpiringNotification $notice): bool => str_contains(
        $notice->body($admin),
        __('sistema.key_expiry.days_left', ['date' => '2026-12-30', 'days' => 29]),
    ));
});

test('a changed date allows the same milestone to send again', function (): void {
    $admin = makeAdminUser();
    Notification::fake();
    $settings = app(KeyExpirySettings::class);
    $settings->fill(['microsoft_login_expires_on' => '2026-12-30'])->save();

    $this->artisan('notifications:key-expiry-reminders')->assertSuccessful();

    $settings->fill(['microsoft_login_expires_on' => '2026-12-31'])->save();
    $this->artisan('notifications:key-expiry-reminders')->assertSuccessful();

    Notification::assertSentToTimes($admin, KeyExpiringNotification::class, 2);
    foreach (['2026-12-30', '2026-12-31'] as $date) {
        $this->assertDatabaseHas('notification_deliveries', [
            'delivery_key' => "key-expiry:microsoft_login:{$date}:30:{$admin->id}",
        ]);
    }
});

test('a missed expiry day can still send an expired notice two days later', function (): void {
    $admin = makeAdminUser();
    Notification::fake();
    app(KeyExpirySettings::class)->fill(['sharepoint_expires_on' => '2026-11-29'])->save();

    $this->artisan('notifications:key-expiry-reminders')->assertSuccessful();

    Notification::assertSentTo($admin, KeyExpiringNotification::class, fn (KeyExpiringNotification $notice): bool => $notice->title($admin) === __(
        'notifications.key_expired_title',
        ['key' => __('settings.key_expiry.sharepoint')],
    ));
});

test('skips missing dates and dates outside the reminder window', function (): void {
    makeAdminUser();
    Notification::fake();
    config(['filesystems.sharepoint.client_secret' => 'configured']);
    app(KeyExpirySettings::class)->fill([
        'microsoft_login_expires_on' => '2026-11-28',
        'other_keys' => [['id' => 'test-key', 'name' => 'Far away', 'expires_on' => '2027-01-01']],
    ])->save();

    $this->artisan('notifications:key-expiry-reminders')->assertSuccessful();

    Notification::assertNothingSent();
});
